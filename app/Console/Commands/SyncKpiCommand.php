<?php

namespace App\Console\Commands;

use App\Services\KpiSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncKpiCommand extends Command
{
    protected $signature = 'kpi:sync {periode? : Periode YYYY-MM, default bulan berjalan} {--url=} {--token=} {--dry-run : Tampilkan payload tanpa mengirim}';

    protected $description = 'Kirim KPI bulanan ke HR app tujuan (batch 100 karyawan, idempoten nik+periode)';

    public function handle(KpiSyncService $service): int
    {
        $periode = $this->argument('periode') ?: now()->format('Y-m');
        $batches = $service->payloads($periode);

        if ($this->option('dry-run')) {
            foreach ($batches as $batch) {
                $this->line(json_encode($batch, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }

            return self::SUCCESS;
        }

        $url = $this->option('url') ?: config('services.kpi_sync.url');
        $token = $this->option('token') ?: config('services.kpi_sync.token');

        if (! $url) {
            $this->error('URL tujuan belum diatur. Gunakan --url= atau env KPI_SYNC_URL.');

            return self::FAILURE;
        }

        $failed = 0;
        foreach ($batches as $batch) {
            $request = Http::acceptJson()
                ->withHeaders(['Idempotency-Key' => 'kpi-'.$periode.'-batch-'.$batch['batch']])
                ->retry(2, 1000);
            if ($token) {
                $request = $request->withToken($token);
            }

            $response = $request->post($url, $batch);
            if ($response->successful()) {
                $written = $response->json('written');
                $detail = $written !== null
                    ? ' — ditulis '.($written ?? '?').', baru '.($response->json('added') ?? '?').', diperbarui '.($response->json('updated') ?? '?')
                    : '';
                $this->info("Batch {$batch['batch']} terkirim (".count($batch['data'])." karyawan) — HTTP {$response->status()}{$detail}");
            } else {
                $failed++;
                $this->error("Batch {$batch['batch']} GAGAL — HTTP {$response->status()}: ".substr($response->body(), 0, 200));
            }
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
