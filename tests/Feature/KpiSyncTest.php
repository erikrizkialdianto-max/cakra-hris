<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class KpiSyncTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_kpi_sync_mengirim_payload_batch_ke_hr_app_tujuan(): void
    {
        $employee = $this->buildEmployee(['code' => 'EMP-00142']);

        foreach ([
            ['2026-06-01', 'present', 'kantor', 90, 88, 0],
            ['2026-06-02', 'late', 'kantor', 70, 72, 10],
            ['2026-06-03', 'present', 'luar_kota', 80, 85, 0],
        ] as [$date, $status, $location, $pct, $score, $late]) {
            Attendance::create([
                'employee_id' => $employee->id,
                'attendance_date' => $date,
                'check_in' => $status === 'late' ? '08:10' : '08:00',
                'check_out' => '17:00',
                'status' => $status,
                'location_type' => $location,
                'approval_status' => 'approved',
                'late_minutes' => $late,
                'kpi_target_in' => 'Target harian',
                'kpi_result_out' => 'Selesai',
                'kpi_achievement_pct' => $pct,
                'kpi_supervisor_score' => $score,
            ]);
        }

        Http::fake([
            'bd-workspace-theta.vercel.app/*' => Http::response(['ok' => true], 200),
        ]);

        $this->artisan('kpi:sync', [
            'periode' => '2026-06',
            '--url' => 'https://bd-workspace-theta.vercel.app/api/kpi-sync',
            '--token' => 'test-token',
        ])->assertExitCode(0);

        Http::assertSent(function ($request) use ($employee) {
            $payload = $request->data();

            return $request->url() === 'https://bd-workspace-theta.vercel.app/api/kpi-sync'
                && $request->hasHeader('Authorization', 'Bearer test-token')
                && $payload['periode'] === '2026-06'
                && $payload['batch'] === '1_of_1'
                && $payload['data'][0]['nik'] === 'EMP-00142'
                && $payload['data'][0]['idempotency_key'] === 'EMP-00142|2026-06'
                && $payload['data'][0]['hari_kerja_hadir'] === 3
                && $payload['data'][0]['hari_dinas_luar'] === 1
                && $payload['data'][0]['total_menit_terlambat'] === 10
                && $payload['data'][0]['rata_rata_kpi_harian'] == 80.0
                && $payload['data'][0]['skor_kpi_final'] == 81.67
                && $payload['data'][0]['status_approval'] === 'verified';
        });
    }

    public function test_kpi_sync_dry_run_tidak_mengirim_request(): void
    {
        $this->buildEmployee();
        Http::fake();

        $this->artisan('kpi:sync', ['periode' => '2026-06', '--dry-run' => true])
            ->assertExitCode(0);

        Http::assertNothingSent();
    }
}
