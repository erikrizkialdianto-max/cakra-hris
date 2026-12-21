<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Employee::query()
            ->visibleTo($request->user())
            ->with(['branch', 'department', 'position']);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($inner) use ($search) {
                $inner->where('full_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%");
            });
        }

        if ($branch = $request->query('branch')) {
            $query->where('branch_id', $branch);
        }

        if ($department = $request->query('department')) {
            $query->where('department_id', $department);
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $employees = $query->orderBy('full_name')->paginate(12)->withQueryString();

        $branches = Branch::query()
            ->when($request->user()->activeCompanyId(), fn ($q, $companyId) => $q->where('company_id', $companyId))
            ->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('employees.index', compact('employees', 'branches', 'departments'));
    }

    public function create(): View
    {
        return view('employees.form', $this->formData(new Employee([
            'status' => 'permanent',
            'join_date' => now(),
            'tax_status' => 'TK/0',
            'risk_ratio' => 0.0024,
            'leave_balance' => 12,
            'overtime_eligible' => true,
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = $data['code'] ?: $this->nextCode();

        $employee = Employee::create($data);
        ActivityLogger::log('create', 'employee', $employee->id, "Tambah karyawan {$employee->full_name}");

        return redirect()->route('employees.show', $employee)->with('success', 'Data karyawan berhasil disimpan.');
    }

    public function show(Request $request, Employee $employee): View
    {
        $this->ensureVisible($request, $employee);

        $month = $request->integer('month', now()->month);
        $year = $request->integer('year', now()->year);
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $attendances = $employee->attendances()
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('attendance_date')
            ->get();

        $summary = [
            'present' => $attendances->whereIn('status', ['present', 'late'])->count(),
            'late' => $attendances->where('status', 'late')->count(),
            'absent' => $attendances->where('status', 'absent')->count(),
            'leave' => $attendances->where('status', 'leave')->count(),
            'overtime' => $attendances->sum('overtime_hours'),
        ];

        $payslips = $employee->payrolls()->with('period')->latest('id')->take(6)->get();
        $contracts = $employee->contracts()->latest('start_date')->get();

        return view('employees.show', compact('employee', 'attendances', 'summary', 'payslips', 'contracts', 'month', 'year'));
    }

    public function edit(Employee $employee): View
    {
        return view('employees.form', $this->formData($employee));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $data = $this->validated($request, $employee);
        $employee->update($data);
        ActivityLogger::log('update', 'employee', $employee->id, "Ubah data karyawan {$employee->full_name}");

        return redirect()->route('employees.show', $employee)->with('success', 'Data karyawan diperbarui.');
    }

    public function storeContract(Request $request, Employee $employee): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['PKWT', 'PKWTT', 'Magang'])],
            'number' => ['required', 'string', 'max:60'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'signed_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee->contracts()->create($data);
        ActivityLogger::log('create', 'contract', $employee->id, "Kontrak {$data['number']} untuk {$employee->full_name}");

        return back()->with('success', 'Kontrak berhasil ditambahkan.');
    }

    private function formData(Employee $employee): array
    {
        return [
            'employee' => $employee,
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('name')->get(),
            'supervisors' => Employee::active()->orderBy('full_name')->get(),
            'taxStatuses' => array_keys(config('hris.ptkp')),
            'statuses' => ['permanent' => 'Karyawan Tetap', 'contract' => 'Kontrak (PKWT)', 'probation' => 'Probation', 'resigned' => 'Resign'],
        ];
    }

    private function validated(Request $request, ?Employee $employee = null): array
    {
        return $request->validate([
            'code' => ['nullable', 'string', 'max:20', Rule::unique('employees', 'code')->ignore($employee)],
            'full_name' => ['required', 'string', 'max:140'],
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_date' => ['nullable', 'date'],
            'birth_place' => ['nullable', 'string', 'max:80'],
            'identity_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:80'],
            'join_date' => ['required', 'date'],
            'resign_date' => ['nullable', 'date', 'after_or_equal:join_date'],
            'status' => ['required', Rule::in(['permanent', 'contract', 'probation', 'resigned'])],
            'branch_id' => ['required', 'exists:branches,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'position_id' => ['required', 'exists:positions,id'],
            'supervisor_id' => ['nullable', 'exists:employees,id', 'not_in:'.($employee?->id ?? 0)],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'fixed_allowance' => ['required', 'numeric', 'min:0'],
            'overtime_eligible' => ['nullable', 'boolean'],
            'tax_status' => ['required', Rule::in(array_keys(config('hris.ptkp')))],
            'risk_ratio' => ['required', 'numeric', 'min:0', 'max:1'],
            'bank_name' => ['nullable', 'string', 'max:60'],
            'bank_account' => ['nullable', 'string', 'max:40'],
            'leave_balance' => ['required', 'integer', 'min:0', 'max:365'],
        ]) + ['overtime_eligible' => $request->boolean('overtime_eligible')];
    }

    private function nextCode(): string
    {
        $last = Employee::query()->orderByDesc('id')->value('code');
        $number = $last ? ((int) preg_replace('/\D/', '', $last)) + 1 : 1;

        return 'CGKN-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private function ensureVisible(Request $request, Employee $employee): void
    {
        $visible = Employee::query()->visibleTo($request->user())->whereKey($employee->id)->exists();
        abort_unless($visible, 403);
    }
}
