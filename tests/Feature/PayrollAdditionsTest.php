<?php

namespace Tests\Feature;

use App\Models\PayrollAddition;
use App\Models\PayrollPeriod;
use App\Services\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PayrollAdditionsTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private function period(int $month = 6): PayrollPeriod
    {
        return PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => $month,
            'status' => 'draft',
        ]);
    }

    public function test_saran_thr_penuh_untuk_masa_kerja_di_atas_setahun(): void
    {
        $employee = $this->buildEmployee(['join_date' => '2024-01-02']);

        $thr = app(PayrollCalculator::class)->suggestedThr($employee, $this->period());

        // 1 bulan upah: gaji pokok 10 jt + tunjangan tetap 2 jt.
        $this->assertSame(12_000_000.0, $thr);
    }

    public function test_saran_thr_proporsional_untuk_masa_kerja_kurang_setahun(): void
    {
        $employee = $this->buildEmployee(['join_date' => '2026-01-15']);

        $thr = app(PayrollCalculator::class)->suggestedThr($employee, $this->period(6));

        // Jan 15 -> 30 Jun = 5 bulan penuh: 5/12 x 12.000.000.
        $this->assertSame(5_000_000.0, $thr);
    }

    public function test_thr_dan_bonus_masuk_bruto_dan_slip(): void
    {
        $employee = $this->buildEmployee(['overtime_eligible' => false]);
        $period = $this->period();

        PayrollAddition::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $employee->id,
            'code' => 'THR',
            'label' => 'THR Idul Fitri 2026',
            'amount' => 12_000_000,
        ]);
        PayrollAddition::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $employee->id,
            'code' => 'BONUS',
            'label' => 'Bonus kinerja',
            'amount' => 1_000_000,
        ]);

        $calculator = app(PayrollCalculator::class);
        $result = $calculator->compute($employee, $period);

        $this->assertSame(12_000_000.0, $result['thr_amount']);
        $this->assertSame(1_000_000.0, $result['bonus_amount']);
        $this->assertEqualsWithDelta(25_000_000, $result['gross'], 1);
        // PPh 21 TER dihitung dari bruto total termasuk THR+bonus.
        $this->assertSame(round(25_000_000 * $calculator->terRate($employee, 25_000_000)), $result['pph21']);

        $codes = collect($calculator->details($employee, $result))->pluck('code');
        $this->assertContains('THR', $codes);
        $this->assertContains('BONUS', $codes);
    }

    public function test_hr_bisa_menambah_thr_dan_melihat_saran(): void
    {
        $branch = $this->buildBranch('PSTHR');
        $employee = $this->buildEmployee(['branch_id' => $branch->id, 'join_date' => '2024-01-02']);
        $period = $this->period();
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)
            ->getJson(route('payroll.thr-suggestion', [$period, $employee]))
            ->assertOk()
            ->assertJsonPath('amount', 12000000);

        $this->actingAs($hr)
            ->post(route('payroll.additions.store', $period), [
                'employee_id' => $employee->id,
                'code' => 'THR',
                'label' => 'THR Idul Fitri 2026',
                'amount' => 12000000,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payroll_additions', [
            'payroll_period_id' => $period->id,
            'employee_id' => $employee->id,
            'code' => 'THR',
        ]);
    }

    public function test_periode_closed_menolak_tambahan_dan_karyawan_tidak_bisa_input(): void
    {
        $employee = $this->buildEmployee();
        $period = $this->period();
        $period->update(['status' => 'closed']);
        $hr = $this->buildUser('hr', $this->buildEmployee());
        $payload = [
            'employee_id' => $employee->id,
            'code' => 'BONUS',
            'amount' => 500000,
        ];

        $this->actingAs($hr)
            ->post(route('payroll.additions.store', $period), $payload)
            ->assertSessionHasErrors('payroll');

        $draft = $this->period(7);
        $staff = $this->buildUser('employee', $employee);
        $this->actingAs($staff)
            ->post(route('payroll.additions.store', $draft), $payload)
            ->assertForbidden();
    }
}
