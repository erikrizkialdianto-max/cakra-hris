<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Branch;
use Database\Seeders\KpiBackfillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class MobileAttendanceTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    // PNG 1x1 transparan sebagai pengganti foto selfie terkompresi.
    private const TINY_PNG = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=';

    private function branchWithCoords(): Branch
    {
        $branch = $this->buildBranch();
        $this->branch = $branch;
        $branch->update(['latitude' => -7.9095000, 'longitude' => 112.6645000, 'radius_meters' => 150]);

        return $branch->fresh();
    }

    public function test_clock_in_dalam_radius_kantor_disetujui_otomatis_dan_kpi_tersimpan(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        Storage::fake('public');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
            'photo' => self::TINY_PNG,
            'kpi_target' => 'Selesaikan 12 rute distribusi',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('kantor', $attendance->location_type);
        $this->assertSame('approved', $attendance->approval_status);
        $this->assertSame('Selesaikan 12 rute distribusi', $attendance->kpi_target_in);
        $this->assertNotNull($attendance->check_in_photo);
        Storage::disk('public')->assertExists($attendance->check_in_photo);

        Carbon::setTestNow();
    }

    public function test_clock_in_luar_radius_tanpa_tujuan_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.3360000,
            'longitude' => 112.7350000,
        ])->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_clock_in_luar_radius_pending_lalu_disetujui_hr_dan_clock_out_kpi(): void
    {
        Carbon::setTestNow('2026-06-01 08:05:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.3360000,
            'longitude' => 112.7350000,
            'note' => 'Kunjungan outlet Surabaya',
            'kpi_target' => 'Kunjungi 8 outlet',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame('luar_kota', $attendance->location_type);
        $this->assertSame('pending', $attendance->approval_status);

        $hr = $this->buildUser('hr', $this->buildEmployee());
        $this->actingAs($hr)->post(route('attendance.approve', $attendance))->assertRedirect();

        $attendance->refresh();
        $this->assertSame('approved', $attendance->approval_status);
        $this->assertNotNull($attendance->approved_at);

        Carbon::setTestNow('2026-06-01 17:10:00');
        $this->postMobileAs($user, '/m/absen/clock-out', [
            'latitude' => -7.3361000,
            'longitude' => 112.7351000,
            'kpi_result' => '7 dari 8 outlet terkunjungi',
            'kpi_achievement_pct' => 88,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame('17:10', $attendance->check_out);
        $this->assertSame('7 dari 8 outlet terkunjungi', $attendance->kpi_result_out);
        $this->assertSame(88, $attendance->kpi_achievement_pct);

        Carbon::setTestNow();
    }

    public function test_backfill_mengisi_kpi_baris_hadir_saja_dan_rekap_tampil(): void
    {
        Carbon::setTestNow('2026-06-15 09:00:00');

        $employee = $this->buildEmployee();
        $present = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-10',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => 'present',
        ]);
        $absent = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-11',
            'status' => 'absent',
        ]);

        (new KpiBackfillSeeder)->run();
        (new KpiBackfillSeeder)->run(); // idempoten: run kedua tidak mengubah nilai

        $present->refresh();
        $this->assertNotNull($present->kpi_target_in);
        $this->assertNotNull($present->kpi_result_out);
        $this->assertGreaterThan(0, $present->kpi_achievement_pct);
        $this->assertNotNull($present->kpi_supervisor_score);

        $this->assertNull($absent->fresh()->kpi_target_in);

        $hr = $this->buildUser('hr', $this->buildEmployee());
        $this->actingAs($hr)->get('/attendance?month=6&year=2026')
            ->assertOk()
            ->assertSee('Rekap KPI')
            ->assertSee('Penilaian Atasan');

        Carbon::setTestNow();
    }

    public function test_penilaian_atasan_hanya_bisa_diisi_atasan_dan_valid(): void
    {
        Carbon::setTestNow('2026-06-15 09:00:00');

        $employee = $this->buildEmployee();
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-10',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => 'present',
            'kpi_target_in' => 'Target harian',
            'kpi_result_out' => 'Selesai',
            'kpi_achievement_pct' => 90,
        ]);

        $hr = $this->buildUser('hr', $this->buildEmployee());
        $this->actingAs($hr)->post(route('attendance.supervisor-score', $attendance), [
            'kpi_supervisor_score' => 87.5,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(87.5, (float) $attendance->fresh()->kpi_supervisor_score);

        // Skor di luar 0–100 ditolak.
        $this->actingAs($hr)->post(route('attendance.supervisor-score', $attendance), [
            'kpi_supervisor_score' => 120,
        ])->assertSessionHasErrors('kpi_supervisor_score');

        // Karyawan biasa tidak bisa menilai.
        $staff = $this->buildUser('employee', $employee);
        $this->actingAs($staff)->post(route('attendance.supervisor-score', $attendance), [
            'kpi_supervisor_score' => 50,
        ])->assertForbidden();

        $this->assertSame(87.5, (float) $attendance->fresh()->kpi_supervisor_score);

        Carbon::setTestNow();
    }

    /** POST absen seperti dari HP: User-Agent mobile + akurasi & waktu tangkap GPS valid. */
    private function postMobileAs($user, string $url, array $data)
    {
        if (! isset($data['gps_samples'])) {
            $lat = (float) ($data['latitude'] ?? 0);
            $lng = (float) ($data['longitude'] ?? 0);
            $data['gps_samples'] = json_encode([
                ['lat' => $lat - 0.00005, 'lng' => $lng - 0.00004, 'acc' => 25, 't' => now()->copy()->subSeconds(6)->toIso8601String()],
                ['lat' => $lat + 0.00003, 'lng' => $lng + 0.00002, 'acc' => 20, 't' => now()->copy()->subSeconds(3)->toIso8601String()],
                ['lat' => $lat, 'lng' => $lng, 'acc' => 22, 't' => now()->toIso8601String()],
            ]);
        }

        return $this->actingAs($user)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Mobile Safari/537.36'])
            ->post($url, array_merge([
                'gps_accuracy' => 25,
                'captured_at' => now()->toIso8601String(),
                'device_timezone' => 'Asia/Jakarta',
            ], $data));
    }

    public function test_absen_dari_browser_desktop_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36'])
            ->post('/m/absen/clock-in', [
                'latitude' => -7.9096000,
                'longitude' => 112.6646000,
                'gps_accuracy' => 10,
                'captured_at' => now()->toIso8601String(),
            ])
            ->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_gps_akurasi_rendah_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
            'gps_accuracy' => 800,
        ])->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_absen_pulang_loncatan_lokasi_mustahil_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Satu menit kemudian tiba-tiba di Surabaya (puluhan km): mustahil, ditolak.
        Carbon::setTestNow('2026-06-01 08:01:00');
        $this->postMobileAs($user, '/m/absen/clock-out', [
            'latitude' => -7.3360000,
            'longitude' => 112.7350000,
        ])->assertSessionHasErrors('attendance');

        $this->assertNull(Attendance::where('employee_id', $employee->id)->firstOrFail()->check_out);

        Carbon::setTestNow();
    }

    public function test_sampel_gps_kurang_dari_3_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
            'gps_samples' => json_encode([
                ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->toIso8601String()],
            ]),
        ])->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_sampel_teleport_antar_titik_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.3360000,
            'longitude' => 112.7350000,
            'note' => 'Kunjungan outlet Surabaya',
            'gps_samples' => json_encode([
                ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->copy()->subSeconds(6)->toIso8601String()],
                ['lat' => -7.3361, 'lng' => 112.7351, 'acc' => 20, 't' => now()->copy()->subSeconds(5)->toIso8601String()],
                ['lat' => -7.3360, 'lng' => 112.7350, 'acc' => 20, 't' => now()->toIso8601String()],
            ]),
        ])->assertSessionHasErrors('attendance');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_koordinat_statis_dan_timezone_mismatch_ditandai_flag(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $samples = [];
        foreach ([6, 3, 0] as $offset) {
            $samples[] = ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 0, 't' => now()->copy()->subSeconds($offset)->toIso8601String()];
        }

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
            'gps_samples' => json_encode($samples),
            'device_timezone' => 'America/New_York',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance = Attendance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertContains('static_coordinates', $attendance->check_in_gps_flags ?? []);
        $this->assertContains('tz_mismatch', $attendance->check_in_gps_flags ?? []);

        Carbon::setTestNow();
    }

    public function test_kpi_bisa_diisi_setelah_absen_dicatat_mesin(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        // Absen masuk tercatat dari mesin fingerprint (bukan dari HP karyawan).
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-01',
            'check_in' => '07:58',
            'status' => 'present',
            'location_type' => 'kantor',
            'approval_status' => 'approved',
            'note' => 'Mesin absensi: Mesin Uji',
        ]);

        $this->postMobileAs($user, route('mobile.kpi-target'), [
            'kpi_target' => 'Selesaikan 12 rute distribusi',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Selesaikan 12 rute distribusi', $attendance->fresh()->kpi_target_in);

        // Pulang juga dicatat mesin, realisasi KPI menyusul dari HP.
        $attendance->update(['check_out' => '17:05']);
        $this->postMobileAs($user, route('mobile.kpi-result'), [
            'kpi_result' => '11 dari 12 rute selesai',
            'kpi_achievement_pct' => 92,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $attendance->refresh();
        $this->assertSame('11 dari 12 rute selesai', $attendance->kpi_result_out);
        $this->assertSame(92, $attendance->kpi_achievement_pct);

        Carbon::setTestNow();
    }

    public function test_kpi_tidak_bisa_diisi_dari_desktop(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-01',
            'check_in' => '07:58',
            'status' => 'present',
        ]);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0'])
            ->post(route('mobile.kpi-target'), ['kpi_target' => 'Harus ditolak'])
            ->assertSessionHasErrors('attendance');

        $this->assertNull($attendance->fresh()->kpi_target_in);

        Carbon::setTestNow();
    }

    public function test_status_polling_memantulkan_approval_terbaru(): void
    {
        Carbon::setTestNow('2026-06-01 09:00:00');
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);
        $attendance = Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-01',
            'check_in' => '08:00',
            'status' => 'present',
            'location_type' => 'luar_kota',
            'approval_status' => 'pending',
        ]);

        $this->actingAs($user)->getJson(route('mobile.status'))
            ->assertOk()
            ->assertJsonPath('approval_status', 'pending')
            ->assertJsonPath('location_type', 'luar_kota');

        // Atasan/HR menyetujui dari web; polling berikutnya harus melihatnya.
        $attendance->update(['approval_status' => 'approved']);

        $this->actingAs($user)->getJson(route('mobile.status'))
            ->assertOk()
            ->assertJsonPath('approval_status', 'approved');

        Carbon::setTestNow();
    }

    public function test_flag_gps_tampil_di_antrean_approval_hr(): void
    {
        Carbon::setTestNow('2026-06-15 09:00:00');
        $employee = $this->buildEmployee();
        Attendance::create([
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-10',
            'check_in' => '08:00',
            'check_out' => '17:00',
            'status' => 'present',
            'location_type' => 'luar_kota',
            'approval_status' => 'pending',
            'note' => 'Kunjungan outlet',
            'check_in_lat' => -7.336,
            'check_in_lng' => 112.735,
            'check_in_gps_flags' => ['static_coordinates', 'tz_mismatch'],
            'kpi_target_in' => 'Target harian',
            'kpi_result_out' => 'Selesai',
            'kpi_achievement_pct' => 90,
        ]);
        $hr = $this->buildUser('hr', $this->buildEmployee());

        $this->actingAs($hr)->get('/attendance?month=6&year=2026')
            ->assertOk()
            ->assertSee('Koordinat GPS identik di semua sampel')
            ->assertSee('Zona waktu HP tidak cocok dengan koordinat');

        Carbon::setTestNow();
    }

    public function test_clock_in_ganda_hari_ini_ditolak(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'latitude' => -7.9096000,
            'longitude' => 112.6646000,
        ])->assertSessionHasErrors('attendance');

        $this->assertSame(1, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_clock_in_tanpa_koordinat_ditolak_validasi(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        $branch = $this->branchWithCoords();
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $this->postMobileAs($user, '/m/absen/clock-in', [
            'gps_samples' => json_encode([
                ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->toIso8601String()],
                ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->toIso8601String()],
                ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->toIso8601String()],
            ]),
        ])->assertSessionHasErrors('latitude');

        $this->assertSame(0, Attendance::where('employee_id', $employee->id)->count());

        Carbon::setTestNow();
    }

    public function test_tamu_tidak_bisa_absen_mobile(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');

        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Mobile Safari/537.36'])
            ->post('/m/absen/clock-in', [
                'latitude' => -7.9096000,
                'longitude' => 112.6646000,
                'gps_accuracy' => 25,
                'captured_at' => now()->toIso8601String(),
                'gps_samples' => json_encode([
                    ['lat' => -7.9096, 'lng' => 112.6646, 'acc' => 20, 't' => now()->toIso8601String()],
                ]),
            ])
            ->assertRedirect();

        $this->assertSame(0, Attendance::count());

        Carbon::setTestNow();
    }
}
