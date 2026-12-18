<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollDetail extends Model
{
    protected $fillable = ['payroll_id', 'code', 'label', 'kind', 'amount', 'sort'];

    protected $casts = ['amount' => 'float', 'sort' => 'integer'];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function getKindLabelAttribute(): string
    {
        return match ($this->kind) {
            'earning' => 'Pendapatan',
            'deduction' => 'Potongan',
            'company_cost' => 'Beban Perusahaan',
            default => ucfirst($this->kind),
        };
    }
}
