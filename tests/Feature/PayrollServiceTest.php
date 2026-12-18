<?php

namespace Tests\Feature;

use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PayrollServiceTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private function period(): PayrollPeriod
    {
        return PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 6,
            'status' => 'draft',
        ]);
    }

    public function test_proses_payroll_untuk_karyawan_aktif_saja(): void
    {
        $active = $this->buildEmployee(['full_name' => 'Aktif']);
        $resigned = $this->buildEmployee([
            'full_name' => 'Resign',
            'status' => 'resigned',
            'resign_date' => '2026-04-30',
        ]);

        $admin = $this->buildUser('admin');
        $period = $this->period();

        $count = app(PayrollService::class)->process($period, $admin);

        $this->assertSame(1, $count);
        $this->assertSame(1, Payroll::where('payroll_period_id', $period->id)->count());
        $this->assertDatabaseHas('payrolls', ['employee_id' => $active->id]);
        $this->assertDatabaseMissing('payrolls', ['employee_id' => $resigned->id]);

        $period->refresh();
        $this->assertSame('processed', $period->status);
        $this->assertNotNull($period->processed_at);
        $this->assertSame($admin->name, $period->processed_by);

        $payroll = Payroll::where('employee_id', $active->id)->firstOrFail();
        $this->assertSame(11, $payroll->details()->count());
    }

    public function test_proses_ulang_tidak_menggandakan_data(): void
    {
        $this->buildEmployee();
        $admin = $this->buildUser('admin');
        $period = $this->period();
        $service = app(PayrollService::class);

        $service->process($period, $admin);
        $service->process($period->refresh(), $admin);

        $this->assertSame(1, Payroll::where('payroll_period_id', $period->id)->count());
        $this->assertSame(11, Payroll::where('payroll_period_id', $period->id)->first()->details()->count());
    }

    public function test_periode_ditutup_tidak_bisa_diproses_lagi(): void
    {
        $this->buildEmployee();
        $admin = $this->buildUser('admin');
        $period = $this->period();
        $service = app(PayrollService::class);

        $service->process($period, $admin);
        $service->close($period->refresh());

        $this->assertSame('closed', $period->fresh()->status);
        $this->assertNotNull($period->fresh()->closed_at);

        $this->expectException(RuntimeException::class);
        $service->process($period->fresh(), $admin);
    }

    public function test_hanya_periode_processed_yang_bisa_ditutup(): void
    {
        $period = $this->period();

        $this->expectException(RuntimeException::class);
        app(PayrollService::class)->close($period);
    }

    public function test_karyawan_masuk_di_tengah_periode_tetap_dihitung(): void
    {
        $this->buildEmployee([
            'join_date' => '2026-06-15',
            'basic_salary' => 8_000_000,
            'fixed_allowance' => 0,
        ]);

        $admin = $this->buildUser('admin');
        $period = $this->period();

        $count = app(PayrollService::class)->process($period, $admin);

        $this->assertSame(1, $count);
    }
}
