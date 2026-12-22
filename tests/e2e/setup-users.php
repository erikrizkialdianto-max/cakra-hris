<?php

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

/**
 * Setup user E2E (idempoten) — dijalankan Playwright globalSetup.
 * Membuat/memperbarui company, branch, employee, dan dua user uji
 * (employee + HR) dengan password yang sama agar browser test bisa login.
 * Aman dijalankan berulang; tidak mengubah data lain.
 */

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$company = Company::updateOrCreate(
    ['code' => 'TEST-E2E'],
    ['name' => 'PT Uji E2E', 'city' => 'Malang'],
);

$branch = Branch::updateOrCreate(
    ['company_id' => $company->id, 'code' => 'PST-E2E'],
    ['name' => 'Kantor Pusat E2E', 'city' => 'Malang', 'latitude' => -7.9095000, 'longitude' => 112.6645000, 'radius_meters' => 150],
);

$department = Department::updateOrCreate(
    ['company_id' => $company->id, 'code' => 'IT-E2E'],
    ['name' => 'Departemen IT E2E'],
);

$position = Position::updateOrCreate(
    ['code' => 'DEV-E2E'],
    ['name' => 'Jabatan E2E', 'level' => 'Staff'],
);

$employee = Employee::updateOrCreate(
    ['code' => 'E2E-0001'],
    [
        'full_name' => 'Karyawan E2E',
        'gender' => 'L',
        'join_date' => '2024-01-02',
        'status' => 'permanent',
        'branch_id' => $branch->id,
        'department_id' => $department->id,
        'position_id' => $position->id,
        'basic_salary' => 10_000_000,
        'fixed_allowance' => 2_000_000,
        'overtime_eligible' => true,
        'tax_status' => 'TK/0',
        'risk_ratio' => 0.0024,
        'leave_balance' => 12,
    ],
);

foreach ([
    ['e2e-employee@cakrahr.test', 'employee', $employee->id],
    ['e2e-hr@cakrahr.test', 'hr', null],
] as [$email, $role, $employeeId]) {
    User::updateOrCreate(
        ['email' => $email],
        [
            'name' => 'User E2E '.$role,
            'password' => 'e2e-password-123',
            'role' => $role,
            'employee_id' => $employeeId,
            'active' => true,
        ],
    );
}

echo "E2E users ready\n";
