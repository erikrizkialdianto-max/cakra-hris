<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Shift;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private function shift(array $attributes = []): Shift
    {
        return Shift::create(array_merge([
            'code' => 'PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'is_cross_day' => false,
        ], $attributes));
    }

    private function attendance(Shift $shift, array $attributes = []): Attendance
    {
        return Attendance::create(array_merge([
            'employee_id' => $this->buildEmployee()->id,
            'attendance_date' => '2026-06-01',
            'shift_id' => $shift->id,
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => 'present',
            'late_minutes' => 0,
            'early_out_minutes' => 0,
        ], $attributes));
    }

    public function test_masuk_tepat_waktu_tidak_terlambat(): void
    {
        $attendance = $this->attendance($this->shift());

        app(AttendanceService::class)->apply($attendance);

        $this->assertSame(0, $attendance->late_minutes);
        $this->assertSame(0, $attendance->early_out_minutes);
        $this->assertSame('present', $attendance->status);
    }

    public function test_keterlambatan_mengubah_status_menjadi_late(): void
    {
        $attendance = $this->attendance($this->shift(), ['check_in' => '08:25', 'check_out' => '17:00']);

        $service = app(AttendanceService::class);
        $service->apply($attendance);

        $this->assertSame(25, $attendance->late_minutes);
        $this->assertSame('late', $attendance->status);

        // Diperbaiki saat data dikoreksi menjadi tepat waktu.
        $attendance->check_in = '07:55';
        $service->apply($attendance);

        $this->assertSame(0, $attendance->late_minutes);
        $this->assertSame('present', $attendance->status);
    }

    public function test_pulang_lebih_awal_dihitung_menit(): void
    {
        $attendance = $this->attendance($this->shift(), ['check_in' => '08:00', 'check_out' => '16:40']);

        app(AttendanceService::class)->apply($attendance);

        $this->assertSame(20, $attendance->early_out_minutes);
    }

    public function test_shift_lintas_hari_menghitung_masuk_dan_pulang(): void
    {
        $shift = $this->shift([
            'code' => 'MALAM',
            'name' => 'Shift Malam',
            'start_time' => '23:00',
            'end_time' => '07:00',
            'is_cross_day' => true,
        ]);

        $attendance = $this->attendance($shift, ['check_in' => '23:10', 'check_out' => '06:45']);

        app(AttendanceService::class)->apply($attendance);

        $this->assertSame(10, $attendance->late_minutes);
        $this->assertSame(15, $attendance->early_out_minutes);
        $this->assertSame('late', $attendance->status);
    }

    public function test_status_cuti_tidak_menghitung_keterlambatan(): void
    {
        $attendance = $this->attendance($this->shift(), [
            'check_in' => '10:00',
            'check_out' => '12:00',
            'status' => 'leave',
            'late_minutes' => 30,
        ]);

        app(AttendanceService::class)->apply($attendance);

        $this->assertSame(0, $attendance->late_minutes);
        $this->assertSame(0, $attendance->early_out_minutes);
        $this->assertNull($attendance->check_in);
        $this->assertNull($attendance->check_out);
    }

    public function test_tanpa_shift_tidak_menghitung_menit(): void
    {
        $attendance = $this->attendance($this->shift(), ['shift_id' => null, 'check_in' => '09:30']);

        app(AttendanceService::class)->apply($attendance);

        $this->assertSame(0, $attendance->late_minutes);
        $this->assertSame('present', $attendance->status);
    }

    public function test_endpoint_web_clock_in_out_dialihkan_ke_absensi_mobile(): void
    {
        Carbon::setTestNow('2026-06-01 08:05:00');

        $this->shift();
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        $this->actingAs($user)->post('/attendance/clock-in')
            ->assertRedirect(route('mobile.attendance'))
            ->assertSessionHasErrors('attendance');
        $this->actingAs($user)->post('/attendance/clock-out')
            ->assertRedirect(route('mobile.attendance'))
            ->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }
}
