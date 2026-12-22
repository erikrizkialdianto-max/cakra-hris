<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\OvertimeRequest;
use App\Models\PayrollPeriod;
use App\Models\Position;
use App\Models\Shift;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::create([
            'code' => 'CGKN',
            'name' => 'PT Cakra Guna Karya Nusa',
            'address' => 'Jl. Raya Mondoroko No. 08, Banjararum, Kec. Singosari',
            'city' => 'Kabupaten Malang',
            'npwp' => '01.234.567.8-901.000',
            'bpjs_kesehatan_no' => '0801 2345 6789',
            'bpjs_tk_no' => '0901 2345 6789',
        ]);

        $branches = collect([
            ['code' => 'MAL', 'name' => 'Kantor Pusat Malang', 'city' => 'Kabupaten Malang', 'address' => 'Jl. Raya Mondoroko No. 08, Singosari', 'latitude' => -7.9095000, 'longitude' => 112.6645000, 'radius_meters' => 150],
            ['code' => 'SBY', 'name' => 'Cabang Surabaya', 'city' => 'Surabaya', 'address' => 'Jl. Rungkut Industri No. 21', 'latitude' => -7.3360000, 'longitude' => 112.7350000, 'radius_meters' => 150],
            ['code' => 'KDR', 'name' => 'Cabang Kediri', 'city' => 'Kediri', 'address' => 'Jl. Dhoho No. 145', 'latitude' => -7.8160000, 'longitude' => 112.0130000, 'radius_meters' => 150],
            ['code' => 'JMR', 'name' => 'Cabang Jember', 'city' => 'Jember', 'address' => 'Jl. Kalimantan No. 88', 'latitude' => -8.1690000, 'longitude' => 113.7230000, 'radius_meters' => 150],
        ])->mapWithKeys(function (array $data) use ($company) {
            $branch = Branch::create($data + ['company_id' => $company->id]);

            return [$branch->code => $branch];
        });

        $departments = collect([
            ['code' => 'IT', 'name' => 'Information Technology'],
            ['code' => 'HRGA', 'name' => 'HR & General Affairs'],
            ['code' => 'FIN', 'name' => 'Finance & Accounting'],
            ['code' => 'SALES', 'name' => 'Sales & Distribution'],
            ['code' => 'WHS', 'name' => 'Warehouse & Logistics'],
            ['code' => 'MKT', 'name' => 'Marketing & Brand'],
        ])->mapWithKeys(function (array $data) use ($company) {
            $department = Department::create($data + ['company_id' => $company->id]);

            return [$department->code => $department];
        });

        $positions = collect([
            ['code' => 'ITM', 'name' => 'IT Manager', 'level' => 'Manager'],
            ['code' => 'DEV', 'name' => 'Full Stack Developer', 'level' => 'Staff'],
            ['code' => 'ITS', 'name' => 'IT Support', 'level' => 'Staff'],
            ['code' => 'HRM', 'name' => 'HR Manager', 'level' => 'Manager'],
            ['code' => 'HRS', 'name' => 'HR Staff', 'level' => 'Staff'],
            ['code' => 'PAY', 'name' => 'Payroll Staff', 'level' => 'Staff'],
            ['code' => 'FINM', 'name' => 'Finance Manager', 'level' => 'Manager'],
            ['code' => 'ACC', 'name' => 'Accounting Staff', 'level' => 'Staff'],
            ['code' => 'SLM', 'name' => 'Sales Manager', 'level' => 'Manager'],
            ['code' => 'SLS', 'name' => 'Sales Supervisor', 'level' => 'Supervisor'],
            ['code' => 'SLA', 'name' => 'Sales Admin', 'level' => 'Staff'],
            ['code' => 'DRV', 'name' => 'Driver Distribusi', 'level' => 'Staff'],
            ['code' => 'WHS', 'name' => 'Warehouse Supervisor', 'level' => 'Supervisor'],
            ['code' => 'MKT', 'name' => 'Marketing Staff', 'level' => 'Staff'],
        ])->mapWithKeys(function (array $data) {
            $position = Position::create($data);

            return [$position->code => $position];
        });

        $shifts = [
            ['code' => 'OFF', 'name' => 'Office 08.00 - 17.00', 'start_time' => '08:00', 'end_time' => '17:00', 'is_cross_day' => false],
            ['code' => 'PAGI', 'name' => 'Shift Pagi 07.00 - 15.00', 'start_time' => '07:00', 'end_time' => '15:00', 'is_cross_day' => false],
            ['code' => 'SIANG', 'name' => 'Shift Siang 15.00 - 23.00', 'start_time' => '15:00', 'end_time' => '23:00', 'is_cross_day' => false],
            ['code' => 'MALAM', 'name' => 'Shift Malam 23.00 - 07.00', 'start_time' => '23:00', 'end_time' => '07:00', 'is_cross_day' => true],
        ];
        foreach ($shifts as $shift) {
            Shift::create($shift);
        }
        $officeShift = Shift::where('code', 'OFF')->first();

        $leaveTypes = collect([
            ['code' => 'CT', 'name' => 'Cuti Tahunan', 'deduct_balance' => true, 'paid' => true],
            ['code' => 'SKT', 'name' => 'Sakit', 'deduct_balance' => false, 'paid' => true],
            ['code' => 'IZN', 'name' => 'Izin', 'deduct_balance' => false, 'paid' => true],
            ['code' => 'CTU', 'name' => 'Cuti Tanpa Upah', 'deduct_balance' => false, 'paid' => false],
            ['code' => 'MEL', 'name' => 'Cuti Melahirkan', 'deduct_balance' => false, 'paid' => true],
        ])->mapWithKeys(function (array $data) {
            $type = LeaveType::create($data);

            return [$type->code => $type];
        });

        $employeeRows = [
            ['Erik Rizki Aldianto', 'L', 'IT', 'DEV', 'MAL', 9_500_000, 1_250_000, 'TK/0', 2019],
            ['Rina Kartika Sari', 'P', 'HRGA', 'HRM', 'MAL', 12_000_000, 1_500_000, 'K/1', 2017],
            ['Bayu Prasetyo', 'L', 'SALES', 'SLM', 'MAL', 12_500_000, 2_000_000, 'K/2', 2016],
            ['Dewi Anggraini', 'P', 'FIN', 'FINM', 'MAL', 13_000_000, 1_500_000, 'K/1', 2015],
            ['Aditya Nugroho', 'L', 'IT', 'ITM', 'MAL', 14_000_000, 1_750_000, 'K/2', 2018],
            ['Siti Nurhaliza', 'P', 'HRGA', 'PAY', 'MAL', 7_000_000, 750_000, 'TK/0', 2021],
            ['Ahmad Fauzi', 'L', 'IT', 'ITS', 'MAL', 6_500_000, 500_000, 'K/0', 2022],
            ['Putri Maharani', 'P', 'FIN', 'ACC', 'MAL', 7_500_000, 750_000, 'TK/0', 2020],
            ['Rizky Ramadhan', 'L', 'SALES', 'SLS', 'MAL', 8_500_000, 1_250_000, 'K/1', 2019],
            ['Nanda Kusuma', 'L', 'SALES', 'SLA', 'MAL', 5_500_000, 500_000, 'TK/0', 2023],
            ['Fajar Hidayat', 'L', 'WHS', 'WHS', 'MAL', 7_000_000, 600_000, 'K/1', 2020],
            ['Slamet Riyadi', 'L', 'WHS', 'DRV', 'MAL', 5_000_000, 400_000, 'K/2', 2018],
            ['Indah Permatasari', 'P', 'MKT', 'MKT', 'MAL', 6_800_000, 600_000, 'TK/0', 2022],
            ['Yoga Pratama', 'L', 'SALES', 'SLS', 'SBY', 8_000_000, 1_000_000, 'K/1', 2019],
            ['Lestari Wulandari', 'P', 'SALES', 'SLA', 'SBY', 5_200_000, 400_000, 'TK/0', 2023],
            ['Hendra Gunawan', 'L', 'FIN', 'ACC', 'SBY', 7_000_000, 600_000, 'K/1', 2021],
            ['Maya Sari', 'P', 'HRGA', 'HRS', 'SBY', 6_200_000, 500_000, 'TK/0', 2022],
            ['Agus Setiawan', 'L', 'WHS', 'DRV', 'SBY', 4_800_000, 400_000, 'K/3', 2017],
            ['Rudi Hartono', 'L', 'SALES', 'SLS', 'KDR', 7_800_000, 1_000_000, 'K/1', 2020],
            ['Anisa Fitriani', 'P', 'SALES', 'SLA', 'KDR', 5_000_000, 400_000, 'TK/0', 2023],
            ['Bambang Wijaya', 'L', 'WHS', 'DRV', 'KDR', 4_700_000, 350_000, 'K/2', 2019],
            ['Citra Dewanti', 'P', 'MKT', 'MKT', 'KDR', 6_000_000, 500_000, 'TK/0', 2023],
            ['Arif Maulana', 'L', 'SALES', 'SLS', 'JMR', 7_500_000, 900_000, 'K/0', 2021],
            ['Nur Aisyah', 'P', 'SALES', 'SLA', 'JMR', 4_900_000, 350_000, 'TK/0', 2024],
            ['Joko Susilo', 'L', 'WHS', 'DRV', 'JMR', 4_600_000, 350_000, 'K/2', 2018],
            ['Melati Kusuma', 'P', 'FIN', 'ACC', 'JMR', 6_300_000, 500_000, 'TK/0', 2022],
            ['Doni Saputra', 'L', 'IT', 'ITS', 'SBY', 6_200_000, 450_000, 'TK/0', 2023],
            ['Wulan Sari', 'P', 'HRGA', 'HRS', 'MAL', 5_800_000, 450_000, 'TK/0', 2024],
        ];

        $employees = collect();
        foreach ($employeeRows as $index => $row) {
            [$name, $gender, $deptCode, $posCode, $branchCode, $salary, $allowance, $tax, $joinYear] = $row;

            $employee = Employee::create([
                'code' => 'CGKN-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'full_name' => $name,
                'gender' => $gender,
                'birth_date' => Carbon::create($joinYear - rand(21, 32), rand(1, 12), rand(1, 27)),
                'birth_place' => $branchCode === 'MAL' ? 'Malang' : ucfirst(strtolower($branchCode)),
                'identity_number' => '3573'.rand(100000000000, 999999999999),
                'email' => strtolower(str_replace(' ', '.', $name)).'@cakrahr.test',
                'phone' => '08'.rand(11, 59).rand(1000000, 9999999),
                'address' => 'Jl. '.['Diponegoro', 'Veteran', 'Ijen', 'Soekarno Hatta', 'Ahmad Yani'][rand(0, 4)].' No. '.rand(1, 120),
                'city' => $branches[$branchCode]->city,
                'join_date' => Carbon::create($joinYear, rand(1, 12), rand(1, 27)),
                'status' => $index < 3 ? 'permanent' : (in_array($index, [9, 14, 19, 23], true) ? 'contract' : 'permanent'),
                'branch_id' => $branches[$branchCode]->id,
                'department_id' => $departments[$deptCode]->id,
                'position_id' => $positions[$posCode]->id,
                'basic_salary' => $salary,
                'fixed_allowance' => $allowance,
                'overtime_eligible' => in_array($posCode, ['DEV', 'ITS', 'WHS', 'DRV', 'SLS', 'ACC', 'PAY'], true),
                'tax_status' => $tax,
                'risk_ratio' => $posCode === 'DRV' ? 0.0054 : 0.0024,
                'bank_name' => ['BCA', 'Mandiri', 'BRI', 'BNI'][rand(0, 3)],
                'bank_account' => (string) rand(1000000000, 9999999999),
                'leave_balance' => rand(4, 12),
            ]);

            Contract::create([
                'employee_id' => $employee->id,
                'type' => $employee->status === 'permanent' ? 'PKWTT' : 'PKWT',
                'number' => 'HRD/'.$joinYear.'/'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'start_date' => $employee->join_date,
                'end_date' => $employee->status === 'contract' ? now()->addMonths(rand(3, 8)) : null,
                'signed_date' => $employee->join_date,
                'note' => 'Kontrak kerja '.$employee->position?->name,
            ]);

            $employees->push($employee);
        }

        // Supervisor: manager/supervisor pada departemen yang sama.
        foreach ($employees as $employee) {
            $supervisor = $employees->first(fn (Employee $candidate) => $candidate->department_id === $employee->department_id
                && in_array($candidate->position?->level, ['Manager', 'Supervisor'], true)
                && $candidate->id !== $employee->id);

            if ($supervisor && $supervisor->position?->level === 'Manager' && $employee->position?->level !== 'Manager') {
                $employee->update(['supervisor_id' => $supervisor->id]);
            }
        }

        $admin = User::create([
            'name' => 'Administrator CakraHR',
            'email' => 'admin@cakrahr.test',
            'password' => 'password',
            'role' => 'admin',
            'active' => true,
        ]);

        User::create([
            'name' => 'Rina Kartika Sari',
            'email' => 'hr@cakrahr.test',
            'password' => 'password',
            'role' => 'hr',
            'employee_id' => $employees[1]->id,
            'active' => true,
        ]);

        User::create([
            'name' => 'Bayu Prasetyo',
            'email' => 'manager@cakrahr.test',
            'password' => 'password',
            'role' => 'manager',
            'employee_id' => $employees[2]->id,
            'active' => true,
        ]);

        User::create([
            'name' => $employees[0]->full_name,
            'email' => 'erik@cakrahr.test',
            'password' => 'password',
            'role' => 'employee',
            'employee_id' => $employees[0]->id,
            'active' => true,
        ]);

        $this->seedAttendance($employees, $officeShift);
        $this->seedLeaveAndOvertime($employees, $leaveTypes);

        $period = PayrollPeriod::create([
            'company_id' => $company->id,
            'year' => now()->subMonthNoOverflow()->year,
            'month' => now()->subMonthNoOverflow()->month,
            'status' => 'draft',
        ]);

        app(PayrollService::class)->process($period, $admin);

        PayrollPeriod::create([
            'company_id' => $company->id,
            'year' => now()->year,
            'month' => now()->month,
            'status' => 'draft',
        ]);
    }

    private function seedAttendance($employees, Shift $officeShift): void
    {
        $start = now()->subMonthNoOverflow()->startOfMonth();
        $today = now()->startOfDay();

        foreach ($employees as $employee) {
            $cursor = $start->copy();
            $shift = $employee->department?->code === 'WHS'
                ? Shift::whereIn('code', ['PAGI', 'SIANG'])->get()->random()
                : $officeShift;

            while ($cursor->lte($today)) {
                // Karyawan demo dibiarkan belum absen hari ini agar tombol
                // "Absen masuk" bisa dicoba saat presentasi.
                if ($employee->is($employees[0]) && $cursor->isSameDay($today)) {
                    $cursor->addDay();

                    continue;
                }

                if ($employee->branch?->code === 'MAL' && $cursor->isSunday()) {
                    $cursor->addDay();

                    continue;
                }
                if ($employee->branch?->code !== 'MAL' && $cursor->isWeekend()) {
                    $cursor->addDay();

                    continue;
                }

                $roll = rand(1, 100);
                $date = $cursor->toDateString();

                if ($roll <= 4) {
                    Attendance::create([
                        'employee_id' => $employee->id,
                        'attendance_date' => $date,
                        'shift_id' => $shift->id,
                        'status' => 'absent',
                        'note' => 'Tidak hadir tanpa keterangan',
                    ]);
                } else {
                    $late = match (true) {
                        $roll <= 10 => rand(5, 15),
                        $roll <= 16 => rand(16, 45),
                        default => 0,
                    };

                    $startTime = Carbon::parse($date.' '.$shift->start_time)->addMinutes($late);
                    $endTime = Carbon::parse($date.' '.$shift->end_time)->addMinutes(rand(-5, 35));
                    if ($shift->is_cross_day) {
                        $endTime->addDay();
                    }

                    Attendance::create([
                        'employee_id' => $employee->id,
                        'attendance_date' => $date,
                        'shift_id' => $shift->id,
                        'check_in' => $startTime->format('H:i'),
                        'check_out' => $endTime->format('H:i'),
                        'status' => $late > 0 ? 'late' : 'present',
                        'late_minutes' => $late,
                        'early_out_minutes' => 0,
                        'overtime_hours' => rand(1, 100) <= 12 ? round(rand(10, 20) / 10, 1) : 0,
                    ]);
                }

                $cursor->addDay();
            }
        }
    }

    private function seedLeaveAndOvertime($employees, $leaveTypes): void
    {
        $samples = [
            [$employees[6], 'CT', now()->addDays(3), now()->addDays(4), 'Acara keluarga di luar kota', 'pending'],
            [$employees[9], 'SKT', now()->subDays(6), now()->subDays(5), 'Demam dan istirahat sesuai surat dokter', 'approved'],
            [$employees[12], 'CT', now()->addDays(10), now()->addDays(12), 'Liburan tahunan', 'pending'],
            [$employees[15], 'IZN', now()->subDays(3), now()->subDays(3), 'Mengurus dokumen kendaraan', 'approved'],
            [$employees[20], 'CT', now()->addDays(7), now()->addDays(7), 'Keperluan pribadi', 'rejected'],
            [$employees[24], 'SKT', now()->subDays(12), now()->subDays(11), 'Sakit', 'approved'],
        ];

        foreach ($samples as [$employee, $typeCode, $start, $end, $reason, $status]) {
            $leave = LeaveRequest::create([
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveTypes[$typeCode]->id,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => max(1, $start->diffInDays($end) + 1),
                'reason' => $reason,
                'status' => $status,
                'approved_by' => $status === 'pending' ? null : $employees[1]->id,
                'approved_at' => $status === 'pending' ? null : now(),
            ]);

            if ($status === 'approved') {
                for ($date = $start->copy(); $date <= $end; $date->addDay()) {
                    if ($date->isWeekend()) {
                        continue;
                    }
                    Attendance::updateOrCreate(
                        ['employee_id' => $employee->id, 'attendance_date' => $date->toDateString()],
                        ['status' => 'leave', 'note' => 'Cuti disetujui']
                    );
                }
            }
        }

        $periodStart = now()->subMonthNoOverflow()->startOfMonth();

        $overtimeSamples = [
            [$employees[0], $periodStart->copy()->addDays(3), '17:30', '20:00', 'Rilis perbaikan sistem absensi', 'approved'],
            [$employees[6], $periodStart->copy()->addDays(6), '17:00', '19:30', 'Instalasi jaringan cabang', 'approved'],
            [$employees[10], $periodStart->copy()->addDays(9), '15:00', '18:00', 'Stock opname gudang', 'approved'],
            [$employees[11], $periodStart->copy()->addDays(12), '17:00', '20:00', 'Pengiriman tambahan', 'approved'],
            [$employees[13], $periodStart->copy()->addDays(15), '17:00', '19:00', 'Follow up distributor', 'approved'],
            [$employees[18], $periodStart->copy()->addDays(18), '16:00', '18:00', 'Rekonsiliasi DO', 'approved'],
            [$employees[22], $periodStart->copy()->addDays(21), '17:00', '18:30', 'Closing laporan penjualan', 'approved'],
            [$employees[27], $periodStart->copy()->addDays(24), '17:00', '19:00', 'Maintenance server cabang', 'pending'],
        ];

        foreach ($overtimeSamples as [$employee, $date, $start, $end, $reason, $status]) {
            $startAt = Carbon::parse($start);
            $endAt = Carbon::parse($end);
            if ($endAt->lte($startAt)) {
                $endAt->addDay();
            }
            $hours = round($startAt->diffInMinutes($endAt) / 60, 2);

            OvertimeRequest::create([
                'employee_id' => $employee->id,
                'overtime_date' => $date->toDateString(),
                'start_time' => $start,
                'end_time' => $end,
                'hours' => $hours,
                'multiplier' => $hours <= 1 ? 1.5 : round((1.5 + (($hours - 1) * 2)) / $hours, 2),
                'reason' => $reason,
                'status' => $status,
                'approved_by' => $status === 'approved' ? $employees[1]->id : null,
                'approved_at' => $status === 'approved' ? now() : null,
            ]);
        }
    }
}
