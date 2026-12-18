<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log(string $action, string $entity, int|string|null $entityId = null, ?string $detail = null, ?User $user = null): void
    {
        $user ??= Auth::user();

        ActivityLog::create([
            'user_id' => $user?->id,
            'actor_name' => $user?->name ?? 'system',
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId !== null ? (string) $entityId : null,
            'detail' => $detail,
            'ip' => request()?->ip(),
        ]);
    }
}
