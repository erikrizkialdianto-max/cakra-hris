<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\ActivityLogger;
use App\Services\AttendanceService;
use App\Services\EmailNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $service,
        private readonly EmailNotifier $notifier,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->integer('month', now()->month);
        $year = $request->integer('year', now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employees = Employee::query()
            ->visibleTo($user)
            ->with(['branch', 'department', 'position'])
            ->when($request->query('branch'), fn ($q, $branch) => $q->where('branch_id', $branch))
            ->when($request->query('department'), fn ($q, $department) => $q->where('department_id', $department))
            ->when($request->query('q'), function ($q, $search) {
                $q->where(fn ($inner) => $inner->where('full_name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            })
            ->orderBy('full_name')
            ->get();

        $attendance = Attendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->keyBy(fn (Attendance $row) => $row->employee_id.'|'.$row->attendance_date->toDateString());

        $days = collect();
        for ($date = $start->copy(); $date <= $end; $date->addDay()) {
            $days->push($date->copy());
        }

        $summary = [
            'present' => $attendance->whereIn('status', ['present', 'late'])->count(),
            'late' => $attendance->where('status', 'late')->count(),
            'absent' => $attendance->where('status', 'absent')->count(),
            'leave' => $attendance->where('status', 'leave')->count(),
        ];

        $kpiAssessments = $user->canApprove()
            ? Attendance::query()
                ->with('employee')
                ->whereNotNull('kpi_target_in')
                ->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))
                ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
                ->latest('attendance_date')
                ->take(20)
                ->get()
            : collect();

        $kpiByEmployee = $attendance
            ->whereNotNull('kpi_target_in')
            ->groupBy('employee_id')
            ->map(fn ($rows) => [
                'days' => $rows->count(),
                'assessed_days' => $rows->whereNotNull('kpi_achievement_pct')->count(),
                'avg_pct' => $rows->whereNotNull('kpi_achievement_pct')->count() > 0
                    ? round($rows->whereNotNull('kpi_achievement_pct')->avg('kpi_achievement_pct'), 1)
                    : 0.0,
                'avg_supervisor' => $rows->whereNotNull('kpi_supervisor_score')->avg('kpi_supervisor_score')
                    ? round($rows->whereNotNull('kpi_supervisor_score')->avg('kpi_supervisor_score'), 1)
                    : null,
            ]);

        $branches = Branch::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        $myEmployee = $user->employee;
        $myAttendance = $myEmployee
            ? Attendance::query()
                ->where('employee_id', $myEmployee->id)
                ->whereDate('attendance_date', Carbon::today())
                ->first()
            : null;

        $pendingApprovals = $user->canApprove()
            ? Attendance::query()
                ->with(['employee.branch'])
                ->where('approval_status', 'pending')
                ->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))
                ->latest('attendance_date')
                ->take(20)
                ->get()
            : collect();

        return view('attendance.index', compact(
            'employees', 'attendance', 'days', 'month', 'year', 'start', 'end',
            'summary', 'branches', 'departments', 'myEmployee', 'myAttendance', 'pendingApprovals', 'kpiByEmployee', 'kpiAssessments'
        ));
    }

    public function clockIn(Request $request): RedirectResponse
    {
        // Absensi mandiri wajib lewat halaman mobile (GPS + selfie + KPI).
        return redirect()->route('mobile.attendance')
            ->withErrors(['attendance' => 'Silakan absen masuk lewat halaman Absensi Mobile agar GPS, selfie, dan KPI tercatat.']);
    }

    public function clockOut(Request $request): RedirectResponse
    {
        // Absensi mandiri wajib lewat halaman mobile (GPS + selfie + KPI).
        return redirect()->route('mobile.attendance')
            ->withErrors(['attendance' => 'Silakan absen pulang lewat halaman Absensi Mobile agar GPS, selfie, dan KPI tercatat.']);
    }

    public function create(Request $request): View
    {
        return view('attendance.form', [
            'attendance' => new Attendance([
                'attendance_date' => $request->query('date', now()->toDateString()),
                'status' => 'present',
            ]),
            'employees' => Employee::query()->visibleTo($request->user())->active()->orderBy('full_name')->get(),
            'shifts' => Shift::orderBy('start_time')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $attendance = new Attendance($data);
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log('create', 'attendance', $attendance->id, "Absensi {$attendance->employee->full_name} {$attendance->attendance_date->format('d/m/Y')}");

        return redirect()->route('attendance.index', ['month' => $attendance->attendance_date->month, 'year' => $attendance->attendance_date->year])
            ->with('success', 'Absensi disimpan.');
    }

    public function edit(Request $request, Attendance $attendance): View
    {
        return view('attendance.form', [
            'attendance' => $attendance,
            'employees' => Employee::query()->visibleTo($request->user())->active()->orderBy('full_name')->get(),
            'shifts' => Shift::orderBy('start_time')->get(),
        ]);
    }

    public function update(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance->fill($this->validated($request, $attendance));
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log('update', 'attendance', $attendance->id, "Ubah absensi {$attendance->employee->full_name}");

        return redirect()->route('attendance.index', ['month' => $attendance->attendance_date->month, 'year' => $attendance->attendance_date->year])
            ->with('success', 'Absensi diperbarui.');
    }

    public function approve(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance->approval_status = 'approved';
        $attendance->approved_by = $request->user()->employee?->id;
        $attendance->approved_at = now();
        $attendance->save();

        ActivityLogger::log('approve', 'attendance', $attendance->id, "Absensi dinas luar {$attendance->employee->full_name} disetujui");

        $this->notifier->notifyUser(
            $attendance->employee?->user,
            'Absen dinas luar Anda disetujui',
            'Absen dinas luar Anda disetujui',
            [
                'Tanggal: '.$attendance->attendance_date->format('d/m/Y').' pukul '.$attendance->check_in.'.',
                'Tujuan: '.($attendance->note ?: '-'),
            ],
            route('attendance.index'),
        );

        return back()->with('success', 'Absensi dinas luar disetujui.');
    }

    public function reject(Request $request, Attendance $attendance): RedirectResponse
    {
        $attendance->approval_status = 'rejected';
        $attendance->approved_by = $request->user()->employee?->id;
        $attendance->approved_at = now();
        $attendance->save();

        ActivityLogger::log('approve', 'attendance', $attendance->id, "Absensi dinas luar {$attendance->employee->full_name} ditolak");

        $this->notifier->notifyUser(
            $attendance->employee?->user,
            'Absen dinas luar Anda ditolak',
            'Absen dinas luar Anda ditolak',
            [
                'Tanggal: '.$attendance->attendance_date->format('d/m/Y').' pukul '.$attendance->check_in.'.',
                'Silakan hubungi atasan atau HR bila ingin mendiskusikan absen ini.',
            ],
            route('attendance.index'),
        );

        return back()->with('success', 'Absensi dinas luar ditolak.');
    }

    public function supervisorScore(Request $request, Attendance $attendance): RedirectResponse
    {
        $data = $request->validate([
            'kpi_supervisor_score' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $attendance->update(['kpi_supervisor_score' => round((float) $data['kpi_supervisor_score'], 2)]);

        ActivityLogger::log('update', 'attendance', $attendance->id, "Skor atasan {$attendance->employee->full_name} {$attendance->attendance_date->format('d/m/Y')} = {$attendance->kpi_supervisor_score}");

        return back()->with('success', 'Skor penilaian atasan disimpan.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        ActivityLogger::log('delete', 'attendance', $attendance->id, "Hapus absensi {$attendance->employee->full_name}");
        $attendance->delete();

        return back()->with('success', 'Absensi dihapus.');
    }

    private function validated(Request $request, ?Attendance $attendance = null): array
    {
        return $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_date' => ['required', 'date', Rule::unique('attendances', 'attendance_date')
                ->where('employee_id', $request->input('employee_id'))
                ->ignore($attendance)],
            'shift_id' => ['nullable', 'exists:shifts,id'],
            'status' => ['required', Rule::in(['present', 'late', 'absent', 'leave', 'holiday', 'off'])],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'overtime_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'note' => ['nullable', 'string', 'max:500'],
        ]) + ['overtime_hours' => (float) $request->input('overtime_hours', 0)];
    }
}
