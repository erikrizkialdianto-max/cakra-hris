<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    protected $fillable = [
        'payroll_period_id', 'employee_id', 'basic_salary', 'allowances', 'overtime_pay',
        'bpjs_kesehatan_employee', 'bpjs_tk_employee', 'pph21', 'other_deduction',
        'bpjs_kesehatan_company', 'bpjs_tk_company', 'gross', 'net',
    ];

    protected $casts = [
        'basic_salary' => 'float',
        'allowances' => 'float',
        'overtime_pay' => 'float',
        'bpjs_kesehatan_employee' => 'float',
        'bpjs_tk_employee' => 'float',
        'pph21' => 'float',
        'other_deduction' => 'float',
        'bpjs_kesehatan_company' => 'float',
        'bpjs_tk_company' => 'float',
        'gross' => 'float',
        'net' => 'float',
    ];

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(PayrollDetail::class)->orderBy('sort');
    }

    public function getTotalDeductionAttribute(): float
    {
        return $this->bpjs_kesehatan_employee + $this->bpjs_tk_employee + $this->pph21 + $this->other_deduction;
    }

    public function getTotalCompanyCostAttribute(): float
    {
        return $this->gross + $this->bpjs_kesehatan_company + $this->bpjs_tk_company;
    }
}
