<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class OvertimeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $requests = OvertimeRequest::query()
            ->with(['employee.branch', 'approver'])
            ->whereIn('employee_id', Employee::query()->visibleTo($user)->select('id'))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($request->query('q'), function ($q, $search) {
                $q->whereHas('employee', fn ($inner) => $inner->where('full_name', 'like', "%{$search}%"));
            })
            ->latest('overtime_date')
            ->paginate(12)
            ->withQueryString();

        return view('overtime.index', [
            'requests' => $requests,
            'employees' => Employee::query()->visibleTo($user)->active()->orderBy('full_name')->get(),
            'canChooseEmployee' => $user->canSeeAllBranches(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'employee_id' => [$user->canSeeAllBranches() ? 'required' : 'nullable', 'exists:employees,id'],
            'overtime_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $employeeId = $user->canSeeAllBranches() ? (int) $data['employee_id'] : $user->employee_id;
        abort_unless($employeeId, 403, 'Akun Anda belum terhubung ke data karyawan.');

        $start = Carbon::parse($data['start_time']);
        $end = Carbon::parse($data['end_time']);
        if ($end->lte($start)) {
            $end->addDay();
        }
        $hours = round($start->diffInMinutes($end) / 60, 2);
        $multiplier = $hours <= 1 ? 1.5 : round((1.5 + (($hours - 1) * 2)) / $hours, 2);

        $overtime = OvertimeRequest::create([
            'employee_id' => $employeeId,
            'overtime_date' => $data['overtime_date'],
            'start_time' => $data['start_time'],
            'end_time' => $data['end_time'],
            'hours' => $hours,
            'multiplier' => $multiplier,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        ActivityLogger::log('create', 'overtime', $overtime->id, 'Pengajuan lembur '.$hours.' jam');

        return back()->with('success', 'Pengajuan lembur dikirim.');
    }

    public function approve(Request $request, OvertimeRequest $overtime): RedirectResponse
    {
        $this->authorizeApproval($request, $overtime);

        if ($overtime->status !== 'pending') {
            return back()->withErrors(['overtime' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $overtime->update([
            'status' => 'approved',
            'approved_by' => $request->user()->employee_id,
            'approved_at' => now(),
        ]);

        $attendance = Attendance::firstOrNew([
            'employee_id' => $overtime->employee_id,
            'attendance_date' => $overtime->overtime_date->toDateString(),
        ]);
        $attendance->status = $attendance->status ?: 'present';
        $attendance->overtime_hours = (float) $attendance->overtime_hours + (float) $overtime->hours;
        $attendance->save();

        ActivityLogger::log('approve', 'overtime', $overtime->id, 'Setujui lembur '.$overtime->employee?->full_name);

        return back()->with('success', 'Lembur disetujui.');
    }

    public function reject(Request $request, OvertimeRequest $overtime): RedirectResponse
    {
        $this->authorizeApproval($request, $overtime);

        if ($overtime->status !== 'pending') {
            return back()->withErrors(['overtime' => 'Pengajuan ini sudah diproses sebelumnya.']);
        }

        $overtime->update(['status' => 'rejected', 'approved_by' => $request->user()->employee_id, 'approved_at' => now()]);
        ActivityLogger::log('reject', 'overtime', $overtime->id, 'Tolak lembur '.$overtime->employee?->full_name);

        return back()->with('success', 'Pengajuan lembur ditolak.');
    }

    private function authorizeApproval(Request $request, OvertimeRequest $overtime): void
    {
        $user = $request->user();
        abort_unless($user->canApprove(), 403);

        $visible = Employee::query()->visibleTo($user)->whereKey($overtime->employee_id)->exists();
        abort_unless($visible, 403, 'Karyawan berada di luar cabang Anda.');
    }
}
