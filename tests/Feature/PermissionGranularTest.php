<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PermissionGranularTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_hr_default_role_tetap_bisa_payroll(): void
    {
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)->get(route('payroll.index'))->assertOk();
    }

    public function test_hr_tanpa_izin_payroll_ditolak_tapi_karyawan_boleh(): void
    {
        $hr = $this->buildUser('hr', $this->buildEmployee(), ['permissions' => ['employees.manage']]);

        $this->actingAs($hr)->get(route('payroll.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('employees.create'))->assertOk();
        $this->actingAs($hr)->get(route('reports.index'))->assertForbidden();
    }

    public function test_manager_default_bisa_laporan_tapi_tidak_payroll(): void
    {
        $manager = $this->buildUser('manager', $this->buildEmployee());

        $this->actingAs($manager)->get(route('reports.index'))->assertOk();
        $this->actingAs($manager)->get(route('payroll.index'))->assertForbidden();
    }

    public function test_admin_selalu_penuh_meski_permissions_kosong(): void
    {
        $admin = $this->buildUser('admin', $this->buildEmployee(), ['permissions' => []]);

        $this->actingAs($admin)->get(route('payroll.index'))->assertOk();
        $this->assertTrue($admin->canAccessModule('payroll.manage'));
    }

    public function test_admin_menyimpan_permissions_pengguna_baru(): void
    {
        $admin = $this->buildUser('admin', $this->buildEmployee());

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'HR Terbatas',
            'email' => 'hr-terbatas@cakrahr.test',
            'password' => 'password',
            'role' => 'hr',
            'active' => 1,
            'permissions' => ['employees.manage'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $user = User::where('email', 'hr-terbatas@cakrahr.test')->firstOrFail();
        $this->assertTrue($user->canAccessModule('employees.manage'));
        $this->assertFalse($user->canAccessModule('payroll.manage'));
    }

    public function test_menu_sidebar_mengikuti_permission(): void
    {
        $limitedHr = $this->buildUser('hr', $this->buildEmployee(), ['permissions' => ['employees.manage']]);

        $this->actingAs($limitedHr)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('payroll.index'), false)
            ->assertDontSee(route('reports.index'), false)
            ->assertDontSee(route('master.index'), false)
            ->assertSee(route('employees.index'), false);

        $defaultHr = $this->buildUser('hr', $this->buildEmployee());
        $this->actingAs($defaultHr)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('payroll.index'), false)
            ->assertSee(route('reports.index'), false)
            ->assertSee(route('master.index'), false)
            ->assertSee(route('logs.index'), false)
            ->assertDontSee(route('users.index'), false);
    }
}
