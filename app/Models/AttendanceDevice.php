<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AttendanceDevice extends Model
{
    protected $fillable = [
        'name',
        'branch_id',
        'token_hash',
        'active',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /** Token polos hanya dikembalikan sekali saat pembuatan/rotasi; yang tersimpan adalah hash-nya. */
    public static function issueToken(): string
    {
        return Str::random(48);
    }

    public static function findByToken(string $plainToken): ?self
    {
        $device = self::active()->where('token_hash', self::hashToken($plainToken))->first();

        return $device && hash_equals($device->token_hash, self::hashToken($plainToken)) ? $device : null;
    }
}
