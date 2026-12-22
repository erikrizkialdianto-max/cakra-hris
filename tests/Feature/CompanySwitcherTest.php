<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class CompanySwitcherTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_admin_default_melihat_perusahaan_pertama_dan_bisa_beralih(): void
    {
        $companyA = $this->buildCompany();
        $branchA = $this->buildBranch();
        $this->branch = $branchA;
        $employeeA = $this->buildEmployee(['full_name' => 'Karyawan Alpha', 'branch_id' => $branchA->id]);

        $companyB = Company::create(['code' => 'ALT', 'name' => 'PT Lain']);
        $branchB = Branch::create(['company_id' => $companyB->id, 'code' => 'ALT1', 'name' => 'Cabang Lain']);
        $employeeB = $this->buildEmployee(['full_name' => 'Karyawan Beta', 'branch_id' => $branchB->id]);

        $admin = $this->buildUser('admin', $employeeA);

        $this->actingAs($admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Karyawan Alpha')
            ->assertDontSee('Karyawan Beta');

        $this->actingAs($admin)->post(route('company.switch'), ['company_id' => $companyB->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Karyawan Beta')
            ->assertDontSee('Karyawan Alpha');
    }

    public function test_karyawan_tidak_bisa_beralih_ke_perusahaan_lain(): void
    {
        $branchA = $this->buildBranch();
        $this->branch = $branchA;
        $employeeA = $this->buildEmployee(['branch_id' => $branchA->id]);
        $companyB = Company::create(['code' => 'ALT', 'name' => 'PT Lain']);
        $staff = $this->buildUser('employee', $employeeA);

        $this->actingAs($staff)->post(route('company.switch'), ['company_id' => $companyB->id])
            ->assertForbidden();
    }

    public function test_switcher_hanya_tampil_bila_akses_multi_perusahaan(): void
    {
        $branchA = $this->buildBranch();
        $this->branch = $branchA;
        $employeeA = $this->buildEmployee(['branch_id' => $branchA->id]);
        $admin = $this->buildUser('admin', $employeeA);

        // Satu perusahaan: switcher tidak tampil.
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('name="company_id"', false);

        Company::create(['code' => 'ALT', 'name' => 'PT Lain']);

        // Dua perusahaan: switcher milik admin/hr tampil.
        $this->actingAs($admin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('name="company_id"', false)
            ->assertSee('PT Lain');
    }
}
