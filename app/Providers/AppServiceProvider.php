<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->validateEnvironment();

        // Di balik Cloudflare Tunnel (X-Forwarded-Proto: https), paksa
        // skema https pada URL yang dibuat aplikasi (aset Vite, asset(), route()).
        if (request()->header('x-forwarded-proto') === 'https') {
            URL::forceScheme('https');
        }
    }

    /**
     * Pilar 1 — startup check: variabel wajib kosong membuat aplikasi
     * gagal booting di production (fail-fast), hanya diperingatkan di lain env.
     */
    private function validateEnvironment(): void
    {
        $missing = [];

        if (empty(config('app.key'))) {
            $missing[] = 'APP_KEY';
        }

        $connection = config('database.default');
        $dbConfig = (array) config('database.connections.'.$connection, []);
        if (in_array($connection, ['mysql', 'pgsql'], true)) {
            if (empty($dbConfig['database'] ?? null)) {
                $missing[] = 'DB_DATABASE';
            }
            if (empty($dbConfig['username'] ?? null)) {
                $missing[] = 'DB_USERNAME';
            }
        }

        if (config('cache.default') === 'redis' || config('queue.default') === 'redis') {
            if (empty(config('database.redis.default.host'))) {
                $missing[] = 'REDIS_HOST';
            }
        }

        if ($missing === []) {
            return;
        }

        $message = 'Konfigurasi wajib belum diatur: '.implode(', ', $missing).'. Lihat .env.example.';

        if (app()->isProduction()) {
            throw new \RuntimeException($message);
        }

        Log::error('[env] '.$message);
    }
}
