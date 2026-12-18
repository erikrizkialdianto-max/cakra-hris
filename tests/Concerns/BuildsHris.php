<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\Position;
use App\Models\User;

trait BuildsHris
{
    protected Company $company;

    protected Branch $branch;

    protected Department $department;

    protected Position $position;

    protected function buildCompany(): Company
    {
        if (! isset($this->company)) {
            $this->company = Company::create([
                'code' => 'TEST',
                'name' => 'PT Uji Coba',
                'city' => 'Malang',
            ]);
        }

        return $this->company;
    }

    protected function buildBranch(string $code = 'PST', string $name = 'Kantor Pusat'): Branch
    {
        return Branch::create([
            'company_id' => $this->buildCompany()->id,
            'code' => $code,
            'name' => $name,
            'city' => 'Malang',
        ]);
    }

    protected function buildDepartment(string $code = 'IT'): Department
    {
        return Department::create([
            'company_id' => $this->buildCompany()->id,
            'code' => $code,
            'name' => 'Departemen '.$code,
        ]);
    }

    protected function buildPosition(string $code = 'DEV'): Position
    {
        return Position::create([
            'code' => $code,
            'name' => 'Jabatan '.$code,
            'level' => 'Staff',
        ]);
    }

    protected function buildEmployee(array $attributes = []): Employee
    {
        $this->buildCompany();
        if (! isset($this->branch)) {
            $this->branch = $this->buildBranch();
        }
        if (! isset($this->department)) {
            $this->department = $this->buildDepartment();
        }
        if (! isset($this->position)) {
            $this->position = $this->buildPosition();
        }

        static $counter = 0;
        $counter++;

        return Employee::create(array_merge([
            'code' => 'EMP-'.str_pad((string) $counter, 4, '0', STR_PAD_LEFT),
            'full_name' => 'Karyawan Uji '.$counter,
            'gender' => 'L',
            'join_date' => '2024-01-02',
            'status' => 'permanent',
            'branch_id' => $this->branch->id,
            'department_id' => $this->department->id,
            'position_id' => $this->position->id,
            'basic_salary' => 10_000_000,
            'fixed_allowance' => 2_000_000,
            'overtime_eligible' => true,
            'tax_status' => 'TK/0',
            'risk_ratio' => 0.0024,
            'leave_balance' => 12,
        ], $attributes));
    }

    protected function buildUser(string $role, ?Employee $employee = null, array $attributes = []): User
    {
        static $userCounter = 0;
        $userCounter++;

        return User::create(array_merge([
            'name' => 'User '.$role.' '.$userCounter,
            'email' => $role.$userCounter.'@cakrahr.test',
            'password' => 'password',
            'role' => $role,
            'employee_id' => $employee?->id,
            'active' => true,
        ], $attributes));
    }

    protected function buildLeaveType(array $attributes = []): LeaveType
    {
        return LeaveType::create(array_merge([
            'code' => 'CT',
            'name' => 'Cuti Tahunan',
            'deduct_balance' => true,
            'paid' => true,
        ], $attributes));
    }
}
