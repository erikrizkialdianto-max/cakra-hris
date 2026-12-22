<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Services\ActivityLogger;
use App\Services\KpiSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->integer('month', now()->month);
        $year = $request->integer('year', now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employeeQuery = Employee::query()->visibleTo($user);
        $employeeIds = (clone $employeeQuery)->pluck('id');

        $headcountByDepartment = Department::query()
            ->withCount(['employees' => fn ($query) => $query->whereIn('id', $employeeIds)->where('status', '!=', 'resigned')])
            ->orderByDesc('employees_count')
            ->get()
            ->filter(fn ($row) => $row->employees_count > 0);

        $headcountByBranch = Branch::query()
            ->withCount(['employees' => fn ($query) => $query->whereIn('id', $employeeIds)->where('status', '!=', 'resigned')])
            ->orderByDesc('employees_count')
            ->get()
            ->filter(fn ($row) => $row->employees_count > 0);

        $attendanceSummary = Attendance::query()
            ->selectRaw('status, COUNT(*) as total')
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->groupBy('status')
            ->pluck('total', 'status');

        $periods = PayrollPeriod::query()
            ->when($user->activeCompanyId(), fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->orderByDesc('year')->orderByDesc('month')->get();
        $selectedPeriod = $request->query('period')
            ? $periods->firstWhere('id', (int) $request->query('period'))
            : ($periods->firstWhere('status', '!=', 'draft') ?? $periods->first());

        $payrollSummary = null;
        if ($selectedPeriod) {
            $payrollSummary = Payroll::query()
                ->selectRaw('SUM(gross) as gross, SUM(net) as net, SUM(pph21) as pph21,
                    SUM(bpjs_kesehatan_employee + bpjs_tk_employee) as bpjs_employee,
                    SUM(bpjs_kesehatan_company + bpjs_tk_company) as bpjs_company, COUNT(*) as headcount')
                ->where('payroll_period_id', $selectedPeriod->id)
                ->first();
        }

        return view('reports.index', compact(
            'month', 'year', 'headcountByDepartment', 'headcountByBranch',
            'attendanceSummary', 'periods', 'selectedPeriod', 'payrollSummary'
        ));
    }

    public function payrollCsv(Request $request): StreamedResponse
    {
        $period = PayrollPeriod::findOrFail($request->integer('period'));
        $rows = Payroll::query()
            ->with(['employee.branch', 'employee.department'])
            ->where('payroll_period_id', $period->id)
            ->orderBy('employee_id')
            ->get();

        return response()->streamDownload(function () use ($rows, $period) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Periode', $period->label]);
            fputcsv($out, ['NIK', 'Nama', 'Cabang', 'Departemen', 'Gaji Pokok', 'Tunjangan', 'Lembur', 'Bruto', 'BPJS Karyawan', 'PPh21', 'Netto']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->employee?->code,
                    $row->employee?->full_name,
                    $row->employee?->branch?->name,
                    $row->employee?->department?->name,
                    $row->basic_salary,
                    $row->allowances,
                    $row->overtime_pay,
                    $row->gross,
                    $row->bpjs_kesehatan_employee + $row->bpjs_tk_employee,
                    $row->pph21,
                    $row->net,
                ]);
            }
            fclose($out);
        }, 'payroll-'.$period->year.'-'.str_pad((string) $period->month, 2, '0', STR_PAD_LEFT).'.csv');
    }

    public function kpiJson(Request $request, KpiSyncService $service): StreamedResponse
    {
        $periode = sprintf('%04d-%02d', $request->integer('year', now()->year), $request->integer('month', now()->month));
        $payloads = $service->payloads($periode);

        return response()->streamDownload(function () use ($payloads) {
            echo json_encode($payloads, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, 'kpi-'.$periode.'.json', ['Content-Type' => 'application/json']);
    }

    /** Kirim KPI periode terpilih langsung ke BD Workspace (KPI_SYNC_URL). */
    public function pushKpi(Request $request, KpiSyncService $service): RedirectResponse
    {
        $request->validate([
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $periode = sprintf('%04d-%02d', $request->integer('year'), $request->integer('month'));

        try {
            $results = $service->push($periode);
        } catch (\Throwable $e) {
            return back()->withErrors(['report' => 'Gagal mengirim KPI ke BD Workspace: '.$e->getMessage()]);
        }

        $sent = collect($results)->where('ok', true)->count();
        $failed = collect($results)->where('ok', false)->first();
        ActivityLogger::log('update', 'kpi_sync', null, "Push KPI {$periode} ke BD Workspace: {$sent}/".count($results).' batch berhasil');

        if ($failed) {
            return back()->withErrors(['report' => "KPI {$periode} terkirim {$sent}/".count($results)." batch. Batch {$failed['batch']} gagal: {$failed['message']}"]);
        }

        return back()->with('success', "KPI {$periode} berhasil dikirim ke BD Workspace (".count($results).' batch).');
    }

    public function attendanceCsv(Request $request): StreamedResponse
    {
        $month = $request->integer('month', now()->month);
        $year = $request->integer('year', now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employeeIds = Employee::query()->visibleTo($request->user())->pluck('id');
        $rows = Attendance::query()
            ->with('employee')
            ->whereIn('employee_id', $employeeIds)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('attendance_date')
            ->orderBy('employee_id')
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'NIK', 'Nama', 'Status', 'Masuk', 'Pulang', 'Terlambat (menit)', 'Pulang Cepat (menit)', 'Lembur (jam)']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->attendance_date->format('Y-m-d'),
                    $row->employee?->code,
                    $row->employee?->full_name,
                    $row->status_label,
                    $row->check_in,
                    $row->check_out,
                    $row->late_minutes,
                    $row->early_out_minutes,
                    $row->overtime_hours,
                ]);
            }
            fclose($out);
        }, 'absensi-'.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).'.csv');
    }
}
