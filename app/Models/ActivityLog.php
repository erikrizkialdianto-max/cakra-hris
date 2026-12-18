<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'actor_name', 'action', 'entity', 'entity_id', 'detail', 'ip'];

    protected $casts = ['created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'login' => 'Login',
            'logout' => 'Logout',
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'approve' => 'Setujui',
            'reject' => 'Tolak',
            'process' => 'Proses',
            'close' => 'Tutup',
            default => ucfirst($this->action),
        };
    }
}
