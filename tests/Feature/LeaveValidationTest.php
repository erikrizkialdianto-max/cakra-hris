<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class LeaveValidationTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_pengajuan_melebihi_saldo_cuti_ditolak(): void
    {
        $employee = $this->buildEmployee(['leave_balance' => 2]);
        $user = $this->buildUser('employee', $employee);
        $type = $this->buildLeaveType();

        $this->actingAs($user)->post('/leave', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-05',
            'reason' => 'Liburan keluarga',
        ])->assertSessionHasErrors('leave');

        $this->assertSame(0, LeaveRequest::count());
    }

    public function test_tanggal_bertumpuk_dengan_pengajuan_aktif_ditolak(): void
    {
        $employee = $this->buildEmployee(['leave_balance' => 12]);
        $user = $this->buildUser('employee', $employee);
        $type = $this->buildLeaveType();

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-12',
            'days' => 3,
            'reason' => 'Keperluan pribadi',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->post('/leave', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-06-11',
            'end_date' => '2026-06-13',
            'reason' => 'Tanggal bentrok',
        ])->assertSessionHasErrors('leave');

        $this->assertSame(1, LeaveRequest::count());
    }

    public function test_akhir_pekan_tidak_dihitung_sebagai_hari_cuti(): void
    {
        $employee = $this->buildEmployee(['leave_balance' => 12]);
        $user = $this->buildUser('employee', $employee);
        $type = $this->buildLeaveType();

        // Jumat 5 Juni 2026 s.d. Senin 8 Juni 2026 = 2 hari kerja.
        $this->actingAs($user)->post('/leave', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-06-05',
            'end_date' => '2026-06-08',
            'reason' => 'Acara keluarga',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(2, LeaveRequest::firstOrFail()->days);
    }

    public function test_cuti_tanpa_potong_saldo_tidak_dibatasi_saldo(): void
    {
        $employee = $this->buildEmployee(['leave_balance' => 0]);
        $user = $this->buildUser('employee', $employee);
        $type = $this->buildLeaveType(['code' => 'SKT', 'name' => 'Sakit', 'deduct_balance' => false]);

        $this->actingAs($user)->post('/leave', [
            'leave_type_id' => $type->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-03',
            'reason' => 'Surat dokter',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(3, LeaveRequest::firstOrFail()->days);
    }
}
