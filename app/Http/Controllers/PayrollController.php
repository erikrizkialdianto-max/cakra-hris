<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollAddition;
use App\Models\PayrollPeriod;
use App\Services\ActivityLogger;
use App\Services\KpiSyncService;
use App\Services\PayrollCalculator;
use App\Services\PayrollService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $service,
        private readonly PayrollCalculator $calculator,
    ) {}

    public function index(): View
    {
        $periods = PayrollPeriod::query()
            ->with('company')
            ->when(auth()->user()?->activeCompanyId(), fn ($query, $companyId) => $query->where('company_id', $companyId))
            ->withCount('payrolls')
            ->withSum('payrolls', 'net')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return view('payroll.index', [
            'periods' => $periods,
            'companies' => Company::orderBy('name')->get(),
            'currentMonth' => now()->month,
            'currentYear' => now()->year,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'month' => ['required', 'integer', 'between:1,12'],
            'year' => ['required', 'integer', 'between:2020,2100'],
        ]);

        $exists = PayrollPeriod::query()
            ->where($data)
            ->exists();

        if ($exists) {
            return back()->withErrors(['month' => 'Periode untuk bulan tersebut sudah ada.']);
        }

        $period = PayrollPeriod::create($data + ['status' => 'draft']);
        ActivityLogger::log('create', 'payroll_period', $period->id, 'Buat periode '.$period->label);

        return redirect()->route('payroll.show', $period)->with('success', 'Periode payroll dibuat.');
    }

    public function show(PayrollPeriod $period): View
    {
        $period->load(['company']);

        $payrolls = Payroll::query()
            ->with(['employee.branch', 'employee.department', 'employee.position'])
            ->where('payroll_period_id', $period->id)
            ->when(request()->query('branch'), fn ($q, $branch) => $q->whereHas('employee', fn ($inner) => $inner->where('branch_id', $branch)))
            ->when(request()->query('q'), function ($q, $search) {
                $q->whereHas('employee', fn ($inner) => $inner->where('full_name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
            })
            ->get();

        $summary = [
            'count' => $payrolls->count(),
            'gross' => $payrolls->sum('gross'),
            'net' => $payrolls->sum('net'),
            'pph21' => $payrolls->sum('pph21'),
            'bpjs_employee' => $payrolls->sum('bpjs_kesehatan_employee') + $payrolls->sum('bpjs_tk_employee'),
            'bpjs_company' => $payrolls->sum('bpjs_kesehatan_company') + $payrolls->sum('bpjs_tk_company'),
            'company_cost' => $payrolls->sum(fn (Payroll $row) => $row->total_company_cost),
        ];

        return view('payroll.show', [
            'period' => $period,
            'payrolls' => $payrolls,
            'summary' => $summary,
            'branches' => Branch::orderBy('name')->get(),
            'additions' => PayrollAddition::query()
                ->with('employee')
                ->where('payroll_period_id', $period->id)
                ->orderBy('id')
                ->get(),
            'employees' => Employee::query()
                ->whereHas('branch', fn ($q) => $q->where('company_id', $period->company_id))
                ->active()
                ->orderBy('full_name')
                ->get(),
        ]);
    }

    public function storeAddition(Request $request, PayrollPeriod $period): RedirectResponse
    {
        if ($period->status === 'closed') {
            return back()->withErrors(['payroll' => 'Periode sudah ditutup; penghasilan tambahan tidak dapat diubah.']);
        }

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'code' => ['required', Rule::in(PayrollAddition::CODES)],
            'label' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:1', 'max:2000000000'],
        ]);

        $addition = PayrollAddition::create($data + [
            'payroll_period_id' => $period->id,
            'label' => $data['label'] ?: ($data['code'] === 'THR' ? 'THR Keagamaan' : 'Bonus'),
        ]);

        ActivityLogger::log('create', 'payroll_addition', $addition->id, "Tambah {$data['code']} periode {$period->label}: Rp".number_format($amount = (float) $data['amount'], 0, ',', '.'));

        return back()->with('success', 'Penghasilan tambahan ditambahkan. Klik Proses payroll untuk memasukkannya ke slip.');
    }

    public function destroyAddition(PayrollPeriod $period, PayrollAddition $addition): RedirectResponse
    {
        abort_unless($addition->payroll_period_id === $period->id, 404);

        if ($period->status === 'closed') {
            return back()->withErrors(['payroll' => 'Periode sudah ditutup; penghasilan tambahan tidak dapat diubah.']);
        }

        ActivityLogger::log('delete', 'payroll_addition', $addition->id, "Hapus {$addition->code} dari periode {$period->label}");
        $addition->delete();

        return back()->with('success', 'Penghasilan tambahan dihapus. Proses ulang payroll untuk memperbarui slip.');
    }

    public function thrSuggestion(PayrollPeriod $period, Employee $employee): JsonResponse
    {
        abort_unless($employee->branch?->company_id === $period->company_id, 404);

        return response()->json(['amount' => $this->calculator->suggestedThr($employee, $period)]);
    }

    public function process(Request $request, PayrollPeriod $period): RedirectResponse
    {
        try {
            $count = $this->service->process($period, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['payroll' => $exception->getMessage()]);
        }

        ActivityLogger::log('process', 'payroll_period', $period->id, "Proses payroll {$period->label} ({$count} karyawan)");

        return redirect()->route('payroll.show', $period)
            ->with('success', "Payroll {$period->label} diproses untuk {$count} karyawan.");
    }

    public function close(Request $request, PayrollPeriod $period): RedirectResponse
    {
        try {
            $this->service->close($period);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['payroll' => $exception->getMessage()]);
        }

        ActivityLogger::log('close', 'payroll_period', $period->id, "Tutup payroll {$period->label}");

        $message = "Payroll {$period->label} ditutup dan dikunci.";

        // Otomatis bila diaktifkan: KPI bulan ini langsung ke BD Workspace,
        // kegagalan sinkron tidak menggagalkan penutupan periode.
        if (config('services.kpi_sync.auto_push_on_close')) {
            try {
                $results = app(KpiSyncService::class)->push(sprintf('%04d-%02d', $period->year, $period->month));
                $failed = collect($results)->where('ok', false)->first();
                $message .= $failed
                    ? " Sinkron KPI ke BD Workspace: batch {$failed['batch']} gagal ({$failed['message']}) — kirim ulang lewat tombol di Laporan."
                    : ' KPI bulan ini otomatis terkirim ke BD Workspace.';
            } catch (\Throwable $e) {
                $message .= ' Sinkron KPI ke BD Workspace gagal: '.$e->getMessage();
            }
        }

        return back()->with('success', $message);
    }

    public function destroy(PayrollPeriod $period): RedirectResponse
    {
        if ($period->status !== 'draft') {
            return back()->withErrors(['payroll' => 'Hanya periode draft yang bisa dihapus.']);
        }

        ActivityLogger::log('delete', 'payroll_period', $period->id, 'Hapus periode '.$period->label);
        $period->delete();

        return redirect()->route('payroll.index')->with('success', 'Periode payroll dihapus.');
    }

    public function payslip(Request $request, Payroll $payroll): View
    {
        $user = $request->user();
        $allowed = $user->canManagePayroll() || $user->employee_id === $payroll->employee_id;
        abort_unless($allowed, 403);

        $payroll->load(['employee.branch', 'employee.department', 'employee.position', 'period.company', 'details']);

        return view('payroll.payslip', compact('payroll'));
    }
}
