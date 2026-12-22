<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    /**
     * Health check untuk smoke test pasca-deploy & monitoring.
     * 200 bila semua komponen wajib sehat, 503 bila ada yang mati.
     * Redis hanya dicek bila memang dipakai cache/queue aplikasi.
     */
    public function __invoke(): JsonResponse
    {
        $checks = ['database' => $this->checkDatabase()];

        if (config('cache.default') === 'redis' || config('queue.default') === 'redis') {
            $checks['redis'] = $this->checkRedis();
        }

        $healthy = ! in_array(false, $checks, true);

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'commit' => $this->commitHash(),
            'checks' => $checks,
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function checkRedis(): bool
    {
        try {
            $result = Redis::ping();

            return $result === true || (string) $result === 'PONG';
        } catch (\Throwable) {
            return false;
        }
    }

    private function commitHash(): ?string
    {
        $fromEnv = env('APP_COMMIT');
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        $gitDir = base_path('.git');
        $head = @file_get_contents($gitDir.'/HEAD');
        if ($head === false) {
            return null;
        }

        $head = trim($head);
        if (! str_starts_with($head, 'ref:')) {
            return substr($head, 0, 12); // detached HEAD: commit hash langsung
        }

        $ref = trim(substr($head, 4));
        $hash = @file_get_contents($gitDir.'/'.$ref);

        return $hash === false ? null : substr(trim($hash), 0, 12);
    }
}
