<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\AttendanceDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class DeviceAttendanceApiTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private AttendanceDevice $device;

    private string $plainToken;

    protected function setUp(): void
    {
        parent::setUp();

        $this->plainToken = AttendanceDevice::issueToken();
        $this->device = AttendanceDevice::create([
            'name' => 'Mesin Uji',
            'token_hash' => AttendanceDevice::hashToken($this->plainToken),
            'active' => true,
        ]);
    }

    public function test_token_salah_ditolak_401(): void
    {
        $employee = $this->buildEmployee();

        $this->postJson('/api/device-attendances', [
            'employee_code' => $employee->code,
            'datetime' => '2026-06-01 08:00:00',
            'type' => 'in',
        ], ['X-Device-Token' => 'token-salah'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Token perangkat tidak valid.');

        $this->assertSame(0, Attendance::count());
    }

    public function test_absen_masuk_dari_mesin_tercatat(): void
    {
        $employee = $this->buildEmployee();

        $this->postJson('/api/device-attendances', [
            'employee_code' => $employee->code,
            'datetime' => '2026-06-01 07:55:00',
            'type' => 'in',
        ], ['X-Device-Token' => $this->plainToken])
            ->assertStatus(201)
            ->assertJsonPath('status', 'created')
            ->assertJsonPath('attendance.check_in', '07:55')
            ->assertJsonPath('attendance.location_type', 'kantor');

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('present', $attendance->status);
        $this->assertSame('Mesin absensi: Mesin Uji', $attendance->note);
        $this->assertNotNull($this->device->fresh()->last_seen_at);
    }

    public function test_event_duplikat_tidak_tercatat_ganda(): void
    {
        $employee = $this->buildEmployee();
        $payload = [
            'employee_code' => $employee->code,
            'datetime' => '2026-06-01 07:55:00',
            'type' => 'in',
        ];

        $this->postJson('/api/device-attendances', $payload, ['X-Device-Token' => $this->plainToken])->assertStatus(201);
        $this->postJson('/api/device-attendances', $payload, ['X-Device-Token' => $this->plainToken])
            ->assertStatus(200)
            ->assertJsonPath('status', 'duplicate');

        $this->assertSame(1, Attendance::where('employee_id', $employee->id)->count());
    }

    public function test_absen_pulang_dari_mesin(): void
    {
        $employee = $this->buildEmployee();
        $headers = ['X-Device-Token' => $this->plainToken];

        $this->postJson('/api/device-attendances', [
            'employee_code' => $employee->code,
            'datetime' => '2026-06-01 08:00:00',
            'type' => 'in',
        ], $headers)->assertStatus(201);

        $this->postJson('/api/device-attendances', [
            'employee_code' => $employee->code,
            'datetime' => '2026-06-01 17:05:00',
            // type kosong: otomatis pulang karena absen masuk sudah ada
        ], $headers)
            ->assertStatus(201)
            ->assertJsonPath('attendance.check_out', '17:05');
    }

    public function test_batch_sebagian_berhasil_sebagian_gagal(): void
    {
        $employee = $this->buildEmployee();

        $response = $this->postJson('/api/device-attendances', [
            'events' => [
                ['employee_code' => $employee->code, 'datetime' => '2026-06-01 08:00:00', 'type' => 'in'],
                ['employee_code' => 'TIDAK-ADA', 'datetime' => '2026-06-01 08:01:00', 'type' => 'in'],
            ],
        ], ['X-Device-Token' => $this->plainToken])
            ->assertOk()
            ->assertJsonPath('results.0.status', 'created')
            ->assertJsonPath('results.1.status', 'employee_not_found');

        $this->assertSame(1, Attendance::where('employee_id', $employee->id)->count());
    }

    public function test_kode_karyawan_tidak_dikenal_single_404(): void
    {
        $this->postJson('/api/device-attendances', [
            'employee_code' => 'TIDAK-ADA',
            'datetime' => '2026-06-01 08:00:00',
            'type' => 'in',
        ], ['X-Device-Token' => $this->plainToken])
            ->assertStatus(404)
            ->assertJsonPath('status', 'employee_not_found');
    }
}
