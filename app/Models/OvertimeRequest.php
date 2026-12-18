<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OvertimeRequest extends Model
{
    protected $fillable = [
        'employee_id', 'overtime_date', 'start_time', 'end_time', 'hours',
        'multiplier', 'reason', 'status', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'overtime_date' => 'date',
        'approved_at' => 'datetime',
        'hours' => 'float',
        'multiplier' => 'float',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    /** Nilai jam lembur menurut UU Ketenagakerjaan (hari kerja). */
    public function getCalculatedHoursAttribute(): float
    {
        $hours = max(0, (float) $this->hours);
        if ($hours <= 0) {
            return 0;
        }

        return $hours <= 1 ? 1.5 * $hours : 1.5 + (($hours - 1) * 2.0);
    }
}
