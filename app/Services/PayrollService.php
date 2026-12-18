<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollService
{
    public function __construct(private readonly PayrollCalculator $calculator) {}

    public function process(PayrollPeriod $period, User $actor): int
    {
        if ($period->status === 'closed') {
            throw new RuntimeException('Periode payroll sudah ditutup dan tidak dapat diproses ulang.');
        }

        $start = Carbon::create($period->year, $period->month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $employees = Employee::query()
            ->where('join_date', '<=', $end->toDateString())
            ->where(fn ($query) => $query->whereNull('resign_date')
                ->orWhere('resign_date', '>=', $start->toDateString()))
            ->orderBy('full_name')
            ->get();

        $count = 0;

        DB::transaction(function () use ($period, $employees, $actor, &$count) {
            Payroll::query()->where('payroll_period_id', $period->id)->delete();

            foreach ($employees as $employee) {
                $result = $this->calculator->compute($employee, $period);

                $payroll = Payroll::create([
                    'payroll_period_id' => $period->id,
                    'employee_id' => $employee->id,
                    'basic_salary' => $result['basic_salary'],
                    'allowances' => $result['allowances'],
                    'overtime_pay' => $result['overtime_pay'],
                    'bpjs_kesehatan_employee' => $result['bpjs_kesehatan_employee'],
                    'bpjs_tk_employee' => $result['bpjs_tk_employee'],
                    'pph21' => $result['pph21'],
                    'other_deduction' => 0,
                    'bpjs_kesehatan_company' => $result['bpjs_kesehatan_company'],
                    'bpjs_tk_company' => $result['bpjs_tk_company'],
                    'gross' => $result['gross'],
                    'net' => $result['net'],
                ]);

                $payroll->details()->createMany($this->calculator->details($employee, $result));
                $count++;
            }

            $period->update([
                'status' => 'processed',
                'processed_at' => now(),
                'processed_by' => $actor->name,
            ]);
        });

        return $count;
    }

    public function close(PayrollPeriod $period): void
    {
        if ($period->status !== 'processed') {
            throw new RuntimeException('Hanya periode yang sudah diproses yang dapat ditutup.');
        }

        $period->update(['status' => 'closed', 'closed_at' => now()]);
    }
}
