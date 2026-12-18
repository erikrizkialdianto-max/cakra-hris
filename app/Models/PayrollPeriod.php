<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    protected $fillable = ['company_id', 'year', 'month', 'status', 'processed_at', 'processed_by', 'closed_at'];

    protected $casts = [
        'processed_at' => 'datetime',
        'closed_at' => 'datetime',
        'year' => 'integer',
        'month' => 'integer',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function getLabelAttribute(): string
    {
        $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

        return ($months[$this->month] ?? $this->month).' '.$this->year;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'processed' => 'Diproses',
            'closed' => 'Ditutup',
            default => ucfirst($this->status),
        };
    }

    public function getIsLockedAttribute(): bool
    {
        return $this->status === 'closed';
    }
}
