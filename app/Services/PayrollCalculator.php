<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\OvertimeRequest;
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

        $gross = $base + $overtimePay;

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

        $pph21 = $this->monthlyPph21($employee, $gross, $tkEmployee, $config);

        $net = $gross - $kesEmployee - $tkEmployee - $pph21;

        return [
            'basic_salary' => $basic,
            'allowances' => $allowance,
            'overtime_hours' => round($overtimeHours, 2),
            'overtime_pay' => $overtimePay,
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
     * PPh 21 disetahunkan dengan tarif progresif UU HPP.
     * Bruto = penghasilan tetap bulanan x 12 + lembur disetahunkan.
     * Pengurang = biaya jabatan (5%, maks 6 jt/tahun) + iuran JHT/JP karyawan.
     */
    public function monthlyPph21(Employee $employee, float $monthlyGross, float $monthlyTkEmployee, array $config): float
    {
        $annualGross = $monthlyGross * 12;
        $biayaJabatan = min($annualGross * $config['biaya_jabatan_rate'], $config['biaya_jabatan_max']);
        $annualTk = $monthlyTkEmployee * 12;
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

        return round($tax / 12);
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
