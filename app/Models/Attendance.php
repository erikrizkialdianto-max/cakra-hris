<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id', 'attendance_date', 'shift_id', 'check_in', 'check_out',
        'status', 'late_minutes', 'early_out_minutes', 'overtime_hours', 'note',
        'location_type', 'approval_status',
        'check_in_lat', 'check_in_lng', 'check_out_lat', 'check_out_lng',
        'check_in_gps_accuracy', 'check_in_captured_at', 'check_in_gps_flags',
        'check_out_gps_accuracy', 'check_out_captured_at', 'check_out_gps_flags',
        'check_in_photo', 'check_out_photo',
        'kpi_target_in', 'kpi_result_out', 'kpi_achievement_pct', 'kpi_supervisor_score',
        'approved_by', 'approved_at',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'late_minutes' => 'integer',
        'early_out_minutes' => 'integer',
        'overtime_hours' => 'float',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
        'check_in_gps_accuracy' => 'float',
        'check_out_gps_accuracy' => 'float',
        'check_in_captured_at' => 'datetime',
        'check_out_captured_at' => 'datetime',
        'check_in_gps_flags' => 'array',
        'check_out_gps_flags' => 'array',
        'kpi_achievement_pct' => 'integer',
        'kpi_supervisor_score' => 'float',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    public function getApprovalLabelAttribute(): string
    {
        return match ($this->approval_status) {
            'pending' => 'Menunggu approval',
            'rejected' => 'Ditolak',
            default => 'Disetujui',
        };
    }

    public function getLocationLabelAttribute(): string
    {
        return ($this->location_type ?? 'kantor') === 'luar_kota' ? 'Dinas luar' : 'Kantor';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'present' => 'Hadir',
            'late' => 'Terlambat',
            'absent' => 'Alpha',
            'leave' => 'Cuti / Izin',
            'holiday' => 'Libur',
            'off' => 'Off',
            default => ucfirst($this->status),
        };
    }
}
