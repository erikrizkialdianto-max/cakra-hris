<?php

namespace Tests\Feature;

use App\Models\OvertimeRequest;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Services\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PayrollCalculatorTest extends TestCase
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

    public function test_menghitung_gaji_lembur_bpjs_dan_pph21(): void
    {
        $employee = $this->buildEmployee();

        OvertimeRequest::create([
            'employee_id' => $employee->id,
            'overtime_date' => '2026-06-10',
            'start_time' => '17:00',
            'end_time' => '19:00',
            'hours' => 2,
            'multiplier' => 1.75,
            'status' => 'approved',
        ]);

        // Pengajuan yang belum disetujui tidak boleh dihitung.
        OvertimeRequest::create([
            'employee_id' => $employee->id,
            'overtime_date' => '2026-06-11',
            'start_time' => '17:00',
            'end_time' => '20:00',
            'hours' => 3,
            'multiplier' => 1.83,
            'status' => 'pending',
        ]);

        $result = app(PayrollCalculator::class)->compute($employee, $this->period());

        // 2 jam lembur = 1,5 + 2 = 3,5 jam upah; 12.000.000 / 173 × 3,5.
        $this->assertEqualsWithDelta(242_775, $result['overtime_pay'], 1);
        $this->assertEqualsWithDelta(12_242_775, $result['gross'], 1);

        // BPJS Kesehatan 1% (di bawah cap) dan JP 1% (terkena cap 10.547.400).
        $this->assertSame(120_000, (int) $result['bpjs_kesehatan_employee']);
        $this->assertSame(480_000, (int) $result['bpjs_kesehatan_company']);
        $this->assertSame(240_000, (int) $result['jht_employee']);
        $this->assertSame(105_474, (int) $result['jp_employee']);
        $this->assertSame(28_800, (int) $result['jkk']);
        $this->assertSame(36_000, (int) $result['jkm']);

        // PPh 21 TER: bruto 12.242.775 kategori A (TK/0) masuk bracket 4%.
        $this->assertSame(489_711, (int) $result['pph21']);
        $this->assertSame(
            (int) $result['net'],
            (int) ($result['gross'] - $result['bpjs_kesehatan_employee'] - $result['bpjs_tk_employee'] - $result['pph21'])
        );
        $this->assertSame(11_287_590, (int) $result['net']);
    }

    public function test_karyawan_tidak_berhak_lembur_tidak_dibayar_lembur(): void
    {
        $employee = $this->buildEmployee(['overtime_eligible' => false]);

        OvertimeRequest::create([
            'employee_id' => $employee->id,
            'overtime_date' => '2026-06-10',
            'start_time' => '17:00',
            'end_time' => '19:00',
            'hours' => 2,
            'multiplier' => 1.75,
            'status' => 'approved',
        ]);

        $result = app(PayrollCalculator::class)->compute($employee, $this->period());

        $this->assertSame(0, (int) $result['overtime_pay']);
        $this->assertEqualsWithDelta(12_000_000, $result['gross'], 1);
    }

    public function test_bpjs_kesehatan_dan_jp_dibatasi_cap(): void
    {
        $employee = $this->buildEmployee([
            'basic_salary' => 20_000_000,
            'fixed_allowance' => 0,
        ]);

        $result = app(PayrollCalculator::class)->compute($employee, $this->period());

        $this->assertSame(120_000, (int) $result['bpjs_kesehatan_employee']);
        $this->assertSame(105_474, (int) $result['jp_employee']);
        // JHT tidak memiliki cap.
        $this->assertSame(400_000, (int) $result['jht_employee']);
    }

    public function test_pph21_nol_untuk_penghasilan_di_bawah_ptkp(): void
    {
        $employee = $this->buildEmployee([
            'basic_salary' => 4_000_000,
            'fixed_allowance' => 0,
            'overtime_eligible' => false,
        ]);

        $result = app(PayrollCalculator::class)->compute($employee, $this->period());

        $this->assertSame(0, (int) $result['pph21']);
    }

    public function test_pajak_setahun_progresif_berlapis(): void
    {
        $config = config('hris');
        $employee = $this->buildEmployee(['tax_status' => 'TK/0']);

        // Bruto setahun 300 jt: 5% x 60 jt + 15% x 122,726 jt (setelah PTKP & biaya jabatan).
        $tax = app(PayrollCalculator::class)->annualPph21($employee, 300_000_000, 0, $config);

        $annualGross = 300_000_000;
        $biayaJabatan = min($annualGross * 0.05, 6_000_000);
        $pkp = floor(($annualGross - $biayaJabatan - 54_000_000) / 1000) * 1000;
        $expected = round(min($pkp, 60_000_000) * 0.05 + max(0, $pkp - 60_000_000) * 0.15);

        $this->assertEqualsWithDelta($expected, $tax, 1);
        $this->assertGreaterThan(13_000_000, $tax);
    }

    public function test_ter_sesuai_contoh_resmi_pp58(): void
    {
        // Contoh PP 58/2023: status K/0, bruto Rp10.000.000/bulan -> TER 2% = Rp200.000.
        $employee = $this->buildEmployee([
            'tax_status' => 'K/0',
            'basic_salary' => 10_000_000,
            'fixed_allowance' => 0,
            'overtime_eligible' => false,
        ]);

        $result = app(PayrollCalculator::class)->compute($employee, $this->period());

        $this->assertSame(200_000, (int) $result['pph21']);
    }

    public function test_batas_bawah_ter_tiap_kategori(): void
    {
        $calculator = app(PayrollCalculator::class);

        // Bracket pertama tiap kategori ber tarif 0%: A s.d. 5,4 jt, B s.d. 6,2 jt, C s.d. 6,6 jt.
        $this->assertSame(0.0, $calculator->terRate($this->buildEmployee(['tax_status' => 'TK/0']), 5_400_000));
        $this->assertSame(0.0, $calculator->terRate($this->buildEmployee(['tax_status' => 'K/1']), 6_200_000));
        $this->assertSame(0.0, $calculator->terRate($this->buildEmployee(['tax_status' => 'K/3']), 6_600_000));
        $this->assertSame(0.0025, $calculator->terRate($this->buildEmployee(['tax_status' => 'TK/0']), 5_400_001));
    }

    public function test_rekonsiliasi_desember_sesuai_contoh_pp58(): void
    {
        $employee = $this->buildEmployee(['tax_status' => 'K/0']);

        // Jan-Nov terkumpul: bruto 11 x 10 jt, iuran 11 x 100 rb, PPh 11 x 200 rb (seperti contoh PP 58/2023).
        $janNov = PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 11,
            'status' => 'processed',
        ]);
        Payroll::create([
            'payroll_period_id' => $janNov->id,
            'employee_id' => $employee->id,
            'gross' => 110_000_000,
            'bpjs_tk_employee' => 1_100_000,
            'pph21' => 2_200_000,
        ]);

        $december = PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 12,
            'status' => 'draft',
        ]);

        // Pajak setahun 2.715.000 - sudah dipotong 2.200.000 = 515.000.
        $tax = app(PayrollCalculator::class)->decemberPph21($employee, $december, 10_000_000, 100_000, config('hris'));

        $this->assertSame(515_000, (int) $tax);
    }
}
