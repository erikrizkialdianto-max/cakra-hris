<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class AuthAndAccessTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/employees')->assertRedirect('/login');
    }

    public function test_pengguna_bisa_login_dan_logout(): void
    {
        $user = $this->buildUser('admin');

        $this->get('/login')->assertOk();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = $this->buildUser('admin', null, ['active' => false]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_karyawan_tidak_bisa_membuka_payroll_dan_data_master(): void
    {
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        $this->actingAs($user)->get('/payroll')->assertForbidden();
        $this->actingAs($user)->get('/master')->assertForbidden();
        $this->actingAs($user)->get('/users')->assertForbidden();
        $this->actingAs($user)->get('/logs')->assertForbidden();
    }

    public function test_admin_bisa_membuka_semua_modul_utama(): void
    {
        $this->buildEmployee();
        $user = $this->buildUser('admin');

        foreach (['/dashboard', '/employees', '/attendance', '/leave', '/overtime', '/payroll', '/reports', '/master', '/users', '/logs'] as $path) {
            $this->actingAs($user)->get($path)->assertOk();
        }
    }

    public function test_manager_hanya_melihat_karyawan_cabangnya(): void
    {
        $ownBranch = $this->buildBranch('A', 'Cabang A');
        $otherBranch = $this->buildBranch('B', 'Cabang B');

        $managerEmployee = $this->buildEmployee(['full_name' => 'Manager A', 'branch_id' => $ownBranch->id]);
        $ownStaff = $this->buildEmployee(['full_name' => 'Staf Cabang A', 'branch_id' => $ownBranch->id]);
        $otherStaff = $this->buildEmployee(['full_name' => 'Staf Cabang B', 'branch_id' => $otherBranch->id]);

        $manager = $this->buildUser('manager', $managerEmployee);

        $this->actingAs($manager)->get('/employees')
            ->assertOk()
            ->assertSee($ownStaff->full_name)
            ->assertDontSee($otherStaff->full_name);

        $this->actingAs($manager)->get('/employees/'.$otherStaff->id)->assertForbidden();
        $this->actingAs($manager)->get('/employees/'.$ownStaff->id)->assertOk();
    }

    public function test_karyawan_tidak_bisa_melihat_slip_gaji_karyawan_lain(): void
    {
        $period = \App\Models\PayrollPeriod::create([
            'company_id' => $this->buildCompany()->id,
            'year' => 2026,
            'month' => 6,
            'status' => 'processed',
        ]);

        $me = $this->buildEmployee();
        $other = $this->buildEmployee();

        $otherPayroll = \App\Models\Payroll::create([
            'payroll_period_id' => $period->id,
            'employee_id' => $other->id,
            'basic_salary' => 5_000_000,
            'allowances' => 0,
            'overtime_pay' => 0,
            'bpjs_kesehatan_employee' => 50_000,
            'bpjs_tk_employee' => 150_000,
            'pph21' => 0,
            'other_deduction' => 0,
            'bpjs_kesehatan_company' => 200_000,
            'bpjs_tk_company' => 300_000,
            'gross' => 5_000_000,
            'net' => 4_800_000,
        ]);

        $user = $this->buildUser('employee', $me);

        $this->actingAs($user)->get('/payroll/'.$otherPayroll->id.'/payslip')->assertForbidden();
    }

    public function test_pengguna_bisa_mengganti_kata_sandi_sendiri(): void
    {
        $user = $this->buildUser('employee');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertRedirect();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia-baru-123', $user->fresh()->password));
    }

    public function test_ganti_kata_sandi_menolak_sandi_lama_yang_salah(): void
    {
        $user = $this->buildUser('employee');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'salah',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->fresh()->password));
    }

    public function test_ganti_kata_sandi_memerlukan_konfirmasi_cocok(): void
    {
        $user = $this->buildUser('employee');

        $this->actingAs($user)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'beda-lagi-456',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->fresh()->password));
    }
}
