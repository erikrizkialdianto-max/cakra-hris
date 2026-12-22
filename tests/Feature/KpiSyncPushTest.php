<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\PayrollPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class KpiSyncPushTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.kpi_sync.url' => 'https://bd-workspace-theta.vercel.app/api/kpi-sync',
            'services.kpi_sync.token' => 'token-uji',
            'services.kpi_sync.source' => 'CAKRAHR',
        ]);
    }

    public function test_push_kpi_mengirim_batch_ke_bd_workspace_dengan_token(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);

        $employee = $this->buildEmployee(['code' => 'CGKN-9001']);
        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-11-10',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => 'present',
            'kpi_target_in' => 'Selesaikan laporan',
            'kpi_result_out' => 'Selesai',
            'kpi_achievement_pct' => 100,
            'kpi_supervisor_score' => 95,
        ]);
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)
            ->post(route('reports.kpi.push'), ['month' => 11, 'year' => 2026])
            ->assertRedirect()
            ->assertSessionHas('success');

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://bd-workspace-theta.vercel.app/api/kpi-sync'
                && $request->header('Authorization')[0] === 'Bearer token-uji'
                && $request['source_system'] === 'CAKRAHR'
                && $request['periode'] === '2026-11'
                && $request['data'][0]['idempotency_key'] === 'CGKN-9001|2026-11'
                && (float) $request['data'][0]['skor_kpi_final'] === 95.0;
        });
    }

    public function test_push_ditolak_bila_url_belum_diatur(): void
    {
        Http::fake();
        config(['services.kpi_sync.url' => '', 'services.kpi_sync.token' => '']);
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)
            ->post(route('reports.kpi.push'), ['month' => 11, 'year' => 2026])
            ->assertRedirect()
            ->assertSessionHasErrors('report');

        Http::assertNothingSent();
    }

    public function test_manager_tidak_bisa_push_kpi(): void
    {
        Http::fake();
        $manager = $this->buildUser('manager', $this->buildEmployee());

        $this->actingAs($manager)
            ->post(route('reports.kpi.push'), ['month' => 11, 'year' => 2026])
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_tutup_periode_payroll_otomatis_push_kpi_bila_diaktifkan(): void
    {
        Http::fake(['*' => Http::response(['ok' => true], 200)]);
        config(['services.kpi_sync.auto_push_on_close' => true]);

        $this->buildEmployee(['code' => 'CGKN-9002']);
        $period = PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 11,
            'status' => 'processed',
        ]);
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)
            ->post(route('payroll.close', $period))
            ->assertRedirect()
            ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'KPI bulan ini otomatis terkirim ke BD Workspace'));

        $this->assertSame('closed', $period->fresh()->status);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://bd-workspace-theta.vercel.app/api/kpi-sync'
            && $request['periode'] === '2026-11');
    }

    public function test_tutup_periode_tanpa_auto_push_tidak_mengirim(): void
    {
        Http::fake();
        config(['services.kpi_sync.auto_push_on_close' => false]);

        $period = PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 11,
            'status' => 'processed',
        ]);
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)->post(route('payroll.close', $period))->assertRedirect()->assertSessionHas('success');

        Http::assertNothingSent();
    }

    public function test_perintah_kpi_sync_mengirim_bulan_berjalan(): void
    {
        Http::fake(['*' => Http::response(['ok' => true, 'written' => 1, 'added' => 0, 'updated' => 1], 200)]);
        $this->buildEmployee(['code' => 'CGKN-9003']);

        $this->artisan('kpi:sync', ['periode' => '2026-12'])
            ->assertExitCode(0)
            ->expectsOutputToContain('diperbarui 1');

        Http::assertSent(fn (Request $request) => $request['periode'] === '2026-12'
            && $request->header('Idempotency-Key')[0] === 'kpi-2026-12-batch-1_of_1');
    }
}
