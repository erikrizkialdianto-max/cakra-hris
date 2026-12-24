<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class KpiSyncService
{
    /**
     * Bangun payload KPI bulanan per batch (maks. 100 karyawan) sesuai
     * standar integrasi roadmap: source_system, periode, batch, data[].
     *
     * @return array<int, array{source_system: string, periode: string, batch: string, data: array<int, array<string, mixed>>}>
     */
    public function payloads(string $periode): array
    {
        $start = Carbon::createFromFormat('Y-m', $periode);
        if ($start === false) {
            throw new InvalidArgumentException('Format periode harus YYYY-MM, mis. 2026-12.');
        }
        $start->startOfMonth();
        $end = $start->copy()->endOfMonth();

        // Akun uji E2E (kode E2E-*) dibuat global setup Playwright di database
        // yang sama — jangan ikut terkirim ke sistem tujuan.
        $employees = Employee::query()->active()
            ->where('code', 'not like', 'E2E-%')
            ->with('branch.company')
            ->orderBy('code')->get(['id', 'code', 'full_name', 'branch_id']);

        $attendances = Attendance::query()
            ->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy('employee_id');

        $source = (string) config('services.kpi_sync.source', 'CAKRAHR');

        $rows = $employees->map(function (Employee $employee) use ($attendances, $periode) {
            $mine = $attendances->get($employee->id) ?? collect();

            $kpiDays = $mine->whereNotNull('kpi_target_in');
            // Rata-rata hanya atas hari yang sudah dinilai (capaian tidak null);
            // hari bertarget yang belum direalisasi tidak dihitung sebagai 0.
            $assessedDays = $kpiDays->whereNotNull('kpi_achievement_pct');
            $avgPct = $assessedDays->count() > 0 ? round((float) $assessedDays->avg('kpi_achievement_pct'), 2) : 0.0;
            $avgSupervisor = $mine->whereNotNull('kpi_supervisor_score')->count() > 0
                ? round((float) $mine->whereNotNull('kpi_supervisor_score')->avg('kpi_supervisor_score'), 2)
                : $avgPct;

            return [
                'nik' => $employee->code,
                'nama' => $employee->full_name,
                'perusahaan' => $employee->branch?->company?->name ?? '',
                'idempotency_key' => $employee->code.'|'.$periode,
                'hari_kerja_hadir' => $mine->whereIn('status', ['present', 'late'])->count(),
                'hari_dinas_luar' => $mine->where('location_type', 'luar_kota')
                    ->where('approval_status', 'approved')->count(),
                'total_menit_terlambat' => (int) $mine->sum('late_minutes'),
                'rata_rata_kpi_harian' => $avgPct,
                'skor_kpi_final' => $avgSupervisor,
                'status_approval' => $mine->contains('approval_status', 'pending') ? 'pending' : 'verified',
            ];
        })->all();

        $batches = array_chunk($rows, 100);
        $total = count($batches);

        return collect($batches)->map(fn ($batch, $index) => [
            'source_system' => $source,
            'periode' => $periode,
            'batch' => ($index + 1).'_of_'.$total,
            'data' => $batch,
        ])->all();
    }

    /**
     * Kirim payload per batch ke aplikasi HR tujuan (KPI_SYNC_URL) dengan
     * Bearer token. Mengembalikan ringkasan per batch; kegagalan satu batch
     * (termasuk koneksi) tidak abort sisanya.
     *
     * @return array<int, array{batch: string, ok: bool, status: int|null, message: string}>
     */
    public function push(string $periode): array
    {
        $url = (string) config('services.kpi_sync.url', '');
        $token = (string) config('services.kpi_sync.token', '');

        if ($url === '' || $token === '') {
            throw new RuntimeException('KPI_SYNC_URL / KPI_SYNC_TOKEN belum diatur di .env.');
        }

        $results = [];
        foreach ($this->payloads($periode) as $payload) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(30)
                    ->post($url, $payload);

                $results[] = [
                    'batch' => $payload['batch'],
                    'ok' => $response->successful(),
                    'status' => $response->status(),
                    'written' => $response->json('written'),
                    'added' => $response->json('added'),
                    'updated' => $response->json('updated'),
                    'message' => $response->successful()
                        ? 'OK'
                        : 'HTTP '.$response->status().': '.str($response->body())->limit(160),
                ];
            } catch (\Throwable $e) {
                $results[] = [
                    'batch' => $payload['batch'],
                    'ok' => false,
                    'status' => null,
                    'message' => $e->getMessage(),
                ];
            }
        }

        return $results;
    }
}
