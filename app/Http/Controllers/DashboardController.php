<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $employeeQuery = Employee::query()->visibleTo($user);
        $today = Carbon::today()->toDateString();

        $employeeIds = (clone $employeeQuery)->pluck('id');

        $headcount = (clone $employeeQuery)->active()->count();
        $contractCount = (clone $employeeQuery)->active()->where('status', 'contract')->count();

        $presentToday = Attendance::query()
            ->whereIn('employee_id', $employeeIds)
            ->whereDate('attendance_date', $today)
            ->whereIn('status', ['present', 'late'])
            ->count();

        $pendingLeave = LeaveRequest::query()->whereIn('employee_id', $employeeIds)->where('status', 'pending')->count();
        $pendingOvertime = OvertimeRequest::query()->whereIn('employee_id', $employeeIds)->where('status', 'pending')->count();

        $lastPeriod = PayrollPeriod::query()
            ->when($user->activeCompanyId(), fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->when(! $user->canSeeAllBranches(), function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->whereIn('status', ['processed', 'closed'])
            ->latest('year')->latest('month')->first();

        $payrollCost = null;
        if ($lastPeriod) {
            $payrollCost = Payroll::query()
                ->where('payroll_period_id', $lastPeriod->id)
                ->when(! $user->canSeeAllBranches() && $user->employee?->branch_id, function ($query) use ($user) {
                    $query->whereHas('employee', fn ($q) => $q->where('branch_id', $user->employee->branch_id));
                })
                ->sum('net');
        }

        $byDepartment = Department::query()
            ->withCount(['employees' => fn ($query) => $query->active()])
            ->orderByDesc('employees_count')
            ->get()
            ->filter(fn ($department) => $department->employees_count > 0)
            ->take(6);

        $maxDepartment = max(1, $byDepartment->max('employees_count') ?? 1);

        $attendanceTrend = collect(range(6, 0))->map(function (int $daysAgo) use ($employeeIds) {
            $date = Carbon::today()->subDays($daysAgo);
            $total = Attendance::query()
                ->whereIn('employee_id', $employeeIds)
                ->whereDate('attendance_date', $date->toDateString())
                ->whereIn('status', ['present', 'late'])
                ->count();

            return ['label' => $date->isoFormat('ddd'), 'date' => $date->format('d/m'), 'value' => $total];
        });

        $maxTrend = max(1, $attendanceTrend->max('value'));

        $recentLogs = ActivityLog::query()->latest('id')->take(6)->get();

        $myEmployee = $user->employee;
        $myAttendance = null;
        $myPayslips = collect();
        if ($myEmployee) {
            $myAttendance = Attendance::query()
                ->where('employee_id', $myEmployee->id)
                ->whereDate('attendance_date', $today)
                ->first();

            $myPayslips = Payroll::query()
                ->with('period')
                ->where('employee_id', $myEmployee->id)
                ->latest('id')
                ->take(3)
                ->get();
        }

        $branchBreakdown = Branch::query()
            ->withCount(['employees' => fn ($query) => $query->active()])
            ->when($user->activeCompanyId(), fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->when(! $user->canSeeAllBranches() && $user->employee?->branch_id, fn ($query) => $query->whereKey($user->employee->branch_id))
            ->orderByDesc('employees_count')
            ->get();

        return view('dashboard', compact(
            'user', 'headcount', 'contractCount', 'presentToday', 'pendingLeave', 'pendingOvertime',
            'lastPeriod', 'payrollCost', 'byDepartment', 'maxDepartment', 'attendanceTrend',
            'maxTrend', 'recentLogs', 'myEmployee', 'myAttendance', 'myPayslips', 'branchBreakdown'
        ));
    }
}
