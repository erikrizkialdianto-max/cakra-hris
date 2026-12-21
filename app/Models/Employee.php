<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'full_name', 'gender', 'birth_date', 'birth_place', 'identity_number',
        'email', 'phone', 'address', 'city', 'join_date', 'resign_date', 'status',
        'branch_id', 'department_id', 'position_id', 'supervisor_id',
        'basic_salary', 'fixed_allowance', 'overtime_eligible', 'tax_status',
        'risk_ratio', 'bank_name', 'bank_account', 'leave_balance',
    ];

    protected $casts = [
        'join_date' => 'date',
        'resign_date' => 'date',
        'birth_date' => 'date',
        'basic_salary' => 'float',
        'fixed_allowance' => 'float',
        'overtime_eligible' => 'boolean',
        'risk_ratio' => 'float',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    public function overtimeRequests(): HasMany
    {
        return $this->hasMany(OvertimeRequest::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', 'resigned');
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (in_array($user->role, ['admin', 'hr'], true)) {
            // Semua cabang dalam perusahaan aktif (switcher topbar).
        } elseif ($user->role === 'manager' && $user->employee?->branch_id) {
            $query->where('branch_id', $user->employee->branch_id);
        } else {
            $query->whereKey($user->employee_id);
        }

        $companyId = $user->activeCompanyId();
        if ($companyId) {
            $query->whereHas('branch', fn (Builder $branch) => $branch->where('company_id', $companyId));
        }

        return $query;
    }

    public function scopeOfCompany(Builder $query, ?int $companyId): Builder
    {
        if (! $companyId) {
            return $query;
        }

        return $query->whereHas('branch', fn (Builder $branch) => $branch->where('company_id', $companyId));
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'permanent' => 'Karyawan Tetap',
            'contract' => 'Kontrak (PKWT)',
            'probation' => 'Probation',
            'resigned' => 'Resign',
            default => ucfirst($this->status),
        };
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status !== 'resigned';
    }

    public function getBranchNameAttribute(): string
    {
        return $this->branch?->name ?? '-';
    }

    public function getDepartmentNameAttribute(): string
    {
        return $this->department?->name ?? '-';
    }

    public function getPositionNameAttribute(): string
    {
        return $this->position?->name ?? '-';
    }

    public function getServiceYearsAttribute(): float
    {
        return round($this->join_date?->diffInYears(now()) ?? 0, 1);
    }
}
