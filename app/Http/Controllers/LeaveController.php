<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\ActivityLogger;
use App\Services\EmailNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly EmailNotifier $notifier) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $requests = LeaveRequest::query()
            ->with(['employee.branch', 'leaveType', 'approver'])
            ->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('q'), function ($q, $search) {
                $q->whereHas('employee', fn ($inner) => $inner->where('full_name', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'pending' => LeaveRequest::query()->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))->where('status', 'pending')->count(),
            'approved' => LeaveRequest::query()->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))->where('status', 'approved')->count(),
            'rejected' => LeaveRequest::query()->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))->where('status', 'rejected')->count(),
        ];

        return view('leave.index', [
            'requests' => $requests,
            'stats' => $stats,
            'types' => LeaveType::orderBy('name')->get(),
            'employees' => Employee::query()->visibleTo($user)->active()->orderBy('full_name')->get(),
            'canChooseEmployee' => $user->canSeeAllBranches(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'employee_id' => [$user->canSeeAllBranches() ? 'required' : 'nullable', 'exists:employees,id'],
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $employeeId = $user->canSeeAllBranches()
            ? (int) $data['employee_id']
            : $user->employee_id;

        abort_unless($employeeId, 403, 'Akun Anda belum terhubung ke data karyawan.');

        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $days = 0;
        for ($date = $start->copy(); $date <= $end; $date->addDay()) {
            if (! $date->isWeekend()) {
                $days++;
            }
        }

        $employee = Employee::findOrFail($employeeId);
        $type = LeaveType::find($data['leave_type_id']);

        if ($type?->deduct_balance && $days > $employee->leave_balance) {
            return back()
                ->withInput()
                ->withErrors(['leave' => "Saldo cuti tidak cukup. Sisa {$employee->leave_balance} hari, diajukan {$days} hari."]);
        }

        $overlap = LeaveRequest::query()
            ->where('employee_id', $employeeId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('start_date', '<=', $data['end_date'])
            ->whereDate('end_date', '>=', $data['start_date'])
            ->exists();

        if ($overlap) {
            return back()
                ->withInput()
                ->withErrors(['leave' => 'Tanggal cuti bertumpuk dengan pengajuan lain yang masih aktif.']);
        }

        $leave = LeaveRequest::create([
            'employee_id' => $employeeId,
            'leave_type_id' => $data['leave_type_id'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'days' => max(1, $days),
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        ActivityLogger::log('create', 'leave', $leave->id, 'Pengajuan cuti '.$leave->days.' hari');

        $this->notifier->notifyApprovers(
            $employee->branch_id,
            'Pengajuan cuti baru — '.$employee->full_name,
            'Pengajuan cuti baru menunggu persetujuan',
            [
                'Nama karyawan: '.$employee->full_name,
                'Jenis cuti: '.($type?->name ?? '-'),
                'Periode: '.$start->format('d/m/Y').' s.d. '.$end->format('d/m/Y').' ('.$leave->days.' hari kerja)',
                'Alasan: '.$data['reason'],
            ],
            route('leave.index'),
        );

        return back()->with('success', 'Pengajuan cuti dikirim dan menunggu persetujuan.');
    }

    public function approve(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorizeApproval($request, $leave);

        if ($leave->status !== 'pending') {
            return back()->withErrors(['leave' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        DB::transaction(function () use ($request, $leave) {
            $leave->update([
                'status' => 'approved',
                'approved_by' => $request->user()->employee_id,
                'approved_at' => now(),
            ]);

            if ($leave->leaveType?->deduct_balance && $leave->employee) {
                $leave->employee->decrement('leave_balance', min($leave->days, $leave->employee->leave_balance));
            }

            for ($date = $leave->start_date->copy(); $date <= $leave->end_date; $date->addDay()) {
                if ($date->isWeekend()) {
                    continue;
                }

                Attendance::updateOrCreate(
                    ['employee_id' => $leave->employee_id, 'attendance_date' => $date->toDateString()],
                    ['status' => 'leave', 'check_in' => null, 'check_out' => null, 'late_minutes' => 0, 'early_out_minutes' => 0, 'note' => 'Cuti disetujui']
                );
            }
        });

        ActivityLogger::log('approve', 'leave', $leave->id, 'Setujui cuti '.$leave->employee?->full_name);

        $this->notifier->notifyUser(
            $leave->employee?->user,
            'Cuti Anda disetujui',
            'Pengajuan cuti Anda disetujui',
            [
                'Periode cuti: '.$leave->start_date->format('d/m/Y').' s.d. '.$leave->end_date->format('d/m/Y').' ('.$leave->days.' hari kerja).',
                'Absensi pada tanggal tersebut sudah ditandai cuti dan saldo cuti Anda diperbarui.',
            ],
            route('leave.index'),
        );

        return back()->with('success', 'Cuti disetujui dan absensi diperbarui.');
    }

    public function reject(Request $request, LeaveRequest $leave): RedirectResponse
    {
        $this->authorizeApproval($request, $leave);

        if ($leave->status !== 'pending') {
            return back()->withErrors(['leave' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $leave->update(['status' => 'rejected', 'approved_by' => $request->user()->employee_id, 'approved_at' => now()]);
        ActivityLogger::log('reject', 'leave', $leave->id, 'Tolak cuti '.$leave->employee?->full_name);

        $this->notifier->notifyUser(
            $leave->employee?->user,
            'Cuti Anda ditolak',
            'Pengajuan cuti Anda ditolak',
            [
                'Periode yang diajukan: '.$leave->start_date->format('d/m/Y').' s.d. '.$leave->end_date->format('d/m/Y').'.',
                'Silakan hubungi atasan atau HR bila ingin mendiskusikan pengajuan ini.',
            ],
            route('leave.index'),
        );

        return back()->with('success', 'Pengajuan cuti ditolak.');
    }

    private function authorizeApproval(Request $request, LeaveRequest $leave): void
    {
        $user = $request->user();
        abort_unless($user->canApprove(), 403);

        $visible = Employee::query()->visibleTo($user)->whereKey($leave->employee_id)->exists();
        abort_unless($visible, 403, 'Karyawan berada di luar cabang Anda.');
    }
}
