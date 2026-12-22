<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\OvertimeRequest;
use App\Models\Payroll;
use App\Models\PayrollAddition;
use App\Models\PayrollPeriod;
use Carbon\Carbon;

class PayrollCalculator
{
    /** @return array<string, float> */
    public function compute(Employee $employee, PayrollPeriod $period): array
    {
        $config = config('hris');
        $start = Carbon::create($period->year, $period->month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $basic = (float) $employee->basic_salary;
        $allowance = (float) $employee->fixed_allowance;
        $base = $basic + $allowance;

        $overtimeHours = (float) OvertimeRequest::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereBetween('overtime_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->sum(fn (OvertimeRequest $request) => $request->calculated_hours);

        $overtimePay = $employee->overtime_eligible
            ? round($base / $config['overtime_divisor'] * $overtimeHours)
            : 0.0;

        // Penghasilan tidak tetap periode ini (THR, bonus, tunjangan lain) dari input HR.
        $additions = PayrollAddition::query()
            ->where('payroll_period_id', $period->id)
            ->where('employee_id', $employee->id)
            ->get();
        $thrAmount = (float) $additions->where('code', 'THR')->sum('amount');
        $bonusAmount = (float) $additions->whereIn('code', ['BONUS', 'TUNJANGAN'])->sum('amount');

        $gross = $base + $overtimePay + $thrAmount + $bonusAmount;

        $kesCap = min($base, (float) $config['bpjs']['kesehatan']['cap']);
        $jpCap = min($base, (float) $config['bpjs']['jp']['cap']);

        $kesEmployee = round($kesCap * $config['bpjs']['kesehatan']['employee']);
        $kesCompany = round($kesCap * $config['bpjs']['kesehatan']['company']);

        $jhtEmployee = round($base * $config['bpjs']['jht']['employee']);
        $jhtCompany = round($base * $config['bpjs']['jht']['company']);

        $jpEmployee = round($jpCap * $config['bpjs']['jp']['employee']);
        $jpCompany = round($jpCap * $config['bpjs']['jp']['company']);

        $jkk = round($base * ((float) $employee->risk_ratio ?: $config['bpjs']['jkk_default']));
        $jkm = round($base * $config['bpjs']['jkm']);

        $tkEmployee = $jhtEmployee + $jpEmployee;
        $tkCompany = $jhtCompany + $jpCompany + $jkk + $jkm;

        $pph21 = $this->pph21ForPeriod($employee, $period, $gross, $tkEmployee, $config);

        $net = $gross - $kesEmployee - $tkEmployee - $pph21;

        return [
            'basic_salary' => $basic,
            'allowances' => $allowance,
            'overtime_hours' => round($overtimeHours, 2),
            'overtime_pay' => $overtimePay,
            'thr_amount' => $thrAmount,
            'bonus_amount' => $bonusAmount,
            'gross' => $gross,
            'bpjs_kesehatan_employee' => $kesEmployee,
            'bpjs_kesehatan_company' => $kesCompany,
            'jht_employee' => $jhtEmployee,
            'jht_company' => $jhtCompany,
            'jp_employee' => $jpEmployee,
            'jp_company' => $jpCompany,
            'jkk' => $jkk,
            'jkm' => $jkm,
            'bpjs_tk_employee' => $tkEmployee,
            'bpjs_tk_company' => $tkCompany,
            'pph21' => $pph21,
            'net' => $net,
        ];
    }

    /**
     * Saran nominal THR: masa kerja >= 12 bulan = 1 bulan upah (gaji pokok +
     * tunjangan tetap); 1-11 bulan proporsional masa/12 (PP 36/2021).
     */
    public function suggestedThr(Employee $employee, PayrollPeriod $period): float
    {
        $base = (float) $employee->basic_salary + (float) $employee->fixed_allowance;
        $periodEnd = Carbon::create($period->year, $period->month, 1)->endOfMonth();
        $months = (int) floor(Carbon::parse($employee->join_date)->diffInMonths($periodEnd));

        if ($months < 1) {
            return 0.0;
        }

        return $months >= 12 ? $base : round($base * $months / 12);
    }

    /**
     * PPh 21 per periode (PP 58/2023 jo. PMK 168/2023):
     * - Januari-November: tarif efektif rata-rata (TER) x bruto sebulan.
     * - Desember: rekonsiliasi setahun memakai tarif progresif Pasal 17,
     *   dikurangi pajak yang sudah dipotong Januari-November.
     */
    public function pph21ForPeriod(Employee $employee, PayrollPeriod $period, float $gross, float $tkEmployee, array $config): float
    {
        if ((int) $period->month === 12) {
            return $this->decemberPph21($employee, $period, $gross, $tkEmployee, $config);
        }

        return round($gross * $this->terRate($employee, $gross));
    }

    /** Kategori TER dari status PTKP: A (TK/0, TK/1, K/0), B (TK/2, TK/3, K/1, K/2), C (K/3). */
    public function terCategory(Employee $employee): string
    {
        return match ($employee->tax_status) {
            'TK/2', 'TK/3', 'K/1', 'K/2' => 'B',
            'K/3' => 'C',
            default => 'A',
        };
    }

    public function terRate(Employee $employee, float $monthlyGross): float
    {
        foreach (config('ter.'.$this->terCategory($employee), []) as $bracket) {
            if ($bracket['up_to'] === null || $monthlyGross <= $bracket['up_to']) {
                return (float) $bracket['rate'];
            }
        }

        return 0.34;
    }

    /**
     * Rekonsiliasi Desember: pajak setahun (progresif) dikurangi yang sudah
     * dipotong Januari-November dari data payroll aktual. Bila belum ada
     * payroll bulan sebelumnya (mis. baru masuk Desember), gaji Desember
     * disetahunkan x12 sebagai aproksimasi.
     */
    public function decemberPph21(Employee $employee, PayrollPeriod $period, float $currentGross, float $currentTkEmployee, array $config): float
    {
        $yearToDate = Payroll::query()
            ->where('employee_id', $employee->id)
            ->whereHas('period', fn ($query) => $query->where('year', $period->year)->where('month', '<', 12))
            ->get(['gross', 'bpjs_tk_employee', 'pph21']);

        if ($yearToDate->isEmpty()) {
            return round($this->annualPph21($employee, $currentGross * 12, $currentTkEmployee * 12, $config) / 12);
        }

        $annualGross = $yearToDate->sum('gross') + $currentGross;
        $annualTk = $yearToDate->sum('bpjs_tk_employee') + $currentTkEmployee;
        $annualTax = $this->annualPph21($employee, $annualGross, $annualTk, $config);
        $alreadyWithheld = (float) $yearToDate->sum('pph21');

        // Kelebihan potong tidak dikembalikan pemberi kerja; karyawan mengklaimnya di SPT tahunan.
        return max(0.0, round($annualTax - $alreadyWithheld));
    }

    /**
     * PPh 21 setahun dengan tarif progresif UU HPP.
     * Pengurang = biaya jabatan (5%, maks 6 jt/tahun) + iuran JHT/JP karyawan + PTKP.
     */
    public function annualPph21(Employee $employee, float $annualGross, float $annualTk, array $config): float
    {
        $biayaJabatan = min($annualGross * $config['biaya_jabatan_rate'], $config['biaya_jabatan_max']);
        $ptkp = (float) ($config['ptkp'][$employee->tax_status] ?? $config['ptkp']['TK/0']);

        $pkp = max(0, $annualGross - $biayaJabatan - $annualTk - $ptkp);
        $pkp = floor($pkp / 1000) * 1000; // pembulatan ke bawah ribuan

        $tax = 0.0;
        $previous = 0.0;
        foreach ($config['pph21_brackets'] as $bracket) {
            $limit = (float) $bracket['limit'];
            $slice = min($pkp, $limit) - $previous;
            if ($slice > 0) {
                $tax += $slice * $bracket['rate'];
            }
            if ($pkp <= $limit) {
                break;
            }
            $previous = $limit;
        }

        return round($tax);
    }

    /** Rincian komponen untuk slip gaji. */
    public function details(Employee $employee, array $result): array
    {
        $rows = [
            ['code' => 'BASIC', 'label' => 'Gaji Pokok', 'kind' => 'earning', 'amount' => $result['basic_salary'], 'sort' => 10],
            ['code' => 'ALLOW', 'label' => 'Tunjangan Tetap', 'kind' => 'earning', 'amount' => $result['allowances'], 'sort' => 20],
        ];

        if ($result['overtime_pay'] > 0) {
            $rows[] = [
                'code' => 'OT', 'label' => 'Upah Lembur ('.$result['overtime_hours'].' jam)', 'kind' => 'earning',
                'amount' => $result['overtime_pay'], 'sort' => 30,
            ];
        }

        if (($result['thr_amount'] ?? 0) > 0) {
            $rows[] = ['code' => 'THR', 'label' => 'THR Keagamaan', 'kind' => 'earning', 'amount' => $result['thr_amount'], 'sort' => 40];
        }

        if (($result['bonus_amount'] ?? 0) > 0) {
            $rows[] = ['code' => 'BONUS', 'label' => 'Bonus / tunjangan tidak tetap', 'kind' => 'earning', 'amount' => $result['bonus_amount'], 'sort' => 50];
        }

        $rows[] = ['code' => 'BPJS_KES_EMP', 'label' => 'BPJS Kesehatan (1%)', 'kind' => 'deduction', 'amount' => $result['bpjs_kesehatan_employee'], 'sort' => 110];
        $rows[] = ['code' => 'JHT_EMP', 'label' => 'JHT (2%)', 'kind' => 'deduction', 'amount' => $result['jht_employee'], 'sort' => 120];
        $rows[] = ['code' => 'JP_EMP', 'label' => 'JP (1%)', 'kind' => 'deduction', 'amount' => $result['jp_employee'], 'sort' => 130];
        $rows[] = ['code' => 'PPH21', 'label' => 'PPh 21', 'kind' => 'deduction', 'amount' => $result['pph21'], 'sort' => 140];

        $rows[] = ['code' => 'JKK', 'label' => 'JKK (perusahaan)', 'kind' => 'company_cost', 'amount' => $result['jkk'], 'sort' => 210];
        $rows[] = ['code' => 'JKM', 'label' => 'JKM (perusahaan)', 'kind' => 'company_cost', 'amount' => $result['jkm'], 'sort' => 220];
        $rows[] = ['code' => 'JHT_CO', 'label' => 'JHT (perusahaan)', 'kind' => 'company_cost', 'amount' => $result['jht_company'], 'sort' => 230];
        $rows[] = ['code' => 'JP_CO', 'label' => 'JP (perusahaan)', 'kind' => 'company_cost', 'amount' => $result['jp_company'], 'sort' => 240];
        $rows[] = ['code' => 'BPJS_KES_CO', 'label' => 'BPJS Kesehatan (perusahaan)', 'kind' => 'company_cost', 'amount' => $result['bpjs_kesehatan_company'], 'sort' => 250];

        return $rows;
    }
}
