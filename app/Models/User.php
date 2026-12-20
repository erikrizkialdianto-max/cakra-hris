<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'employee_id',
        'active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'active' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'hr' => 'HR / Payroll',
            'manager' => 'Manager Cabang',
            'employee' => 'Karyawan',
            default => ucfirst($this->role),
        };
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isHr(): bool
    {
        return $this->role === 'hr';
    }

    public function isManager(): bool
    {
        return $this->role === 'manager';
    }

    public function canSeeAllBranches(): bool
    {
        return in_array($this->role, ['admin', 'hr'], true);
    }

    public function canApprove(): bool
    {
        return in_array($this->role, ['admin', 'hr', 'manager'], true);
    }

    public function canManagePayroll(): bool
    {
        return in_array($this->role, ['admin', 'hr'], true);
    }

    public function canManageMaster(): bool
    {
        return in_array($this->role, ['admin', 'hr'], true);
    }

    public function canManageUsers(): bool
    {
        return $this->role === 'admin';
    }

    public function scopeForBranch($query, ?int $branchId)
    {
        return $branchId ? $query->whereHas('employee', fn ($q) => $q->where('branch_id', $branchId)) : $query;
    }
}
