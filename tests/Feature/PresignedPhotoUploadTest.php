<?php

namespace Tests\Feature;

use App\Models\Attendance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PresignedPhotoUploadTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private const MOBILE_UA = 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 Mobile Safari/537.36';

    public function test_tamu_tidak_bisa_minta_url_upload(): void
    {
        $this->withHeaders(['User-Agent' => self::MOBILE_UA])
            ->post('/m/absen/photo-url', ['kind' => 'in'])
            ->assertRedirect();
    }

    public function test_storage_belum_terkonfigurasi_menolak_503(): void
    {
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        config(['filesystems.disks.r2.bucket' => null]);
        config(['hris.attendance_security.photo_disk' => 'r2']);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::MOBILE_UA])
            ->postJson('/m/absen/photo-url', ['kind' => 'in'])
            ->assertStatus(503);
    }

    public function test_presigned_url_diterbitkan_untuk_karyawan(): void
    {
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        config([
            'filesystems.disks.r2.bucket' => 'cakrahr-attendance-photos',
            'filesystems.disks.r2.key' => 'AKIA_TEST_DUMMY',
            'filesystems.disks.r2.secret' => 'test-secret-dummy',
            'filesystems.disks.r2.endpoint' => 'https://account123.r2.cloudflarestorage.com',
            'filesystems.disks.r2.region' => 'auto',
            'hris.attendance_security.photo_disk' => 'r2',
        ]);
        Storage::purge('r2');

        $response = $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::MOBILE_UA])
            ->postJson('/m/absen/photo-url', ['kind' => 'in'])
            ->assertOk()
            ->assertJsonPath('path', fn ($path) => is_string($path) && str_starts_with($path, 'attendances/'.$employee->id.'-in-'))
            ->assertJsonStructure(['url', 'path', 'expires_at']);

        $this->assertStringContainsString('cakrahr-attendance-photos', $response->json('url'));
    }

    public function test_halaman_mobile_memakai_alur_presigned(): void
    {
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::MOBILE_UA])
            ->get('/m/absen')
            ->assertOk()
            ->assertSee('photoUploadUrl', false)
            ->assertSee('name="photo_path"', false)
            ->assertSee('name="photo_sha256"', false);
    }

    public function test_clock_in_menerima_photo_path_yang_terverifikasi(): void
    {
        Carbon::setTestNow('2026-06-01 08:00:00');
        Storage::fake('r2');
        config(['hris.attendance_security.photo_disk' => 'r2']);

        $branch = $this->buildBranch();
        $this->branch = $branch;
        $branch->update(['latitude' => -7.9095000, 'longitude' => 112.6645000, 'radius_meters' => 150]);
        $employee = $this->buildEmployee(['branch_id' => $branch->id]);
        $user = $this->buildUser('employee', $employee);

        $path = 'attendances/'.$employee->id.'-in-uji.jpg';
        Storage::disk('r2')->put($path, str_repeat('x', 1024));

        $lat = -7.9096000;
        $lng = 112.6646000;
        $this->actingAs($user)
            ->withHeaders(['User-Agent' => self::MOBILE_UA])
            ->post('/m/absen/clock-in', [
                'latitude' => $lat,
                'longitude' => $lng,
                'gps_accuracy' => 25,
                'captured_at' => now()->toIso8601String(),
                'device_timezone' => 'Asia/Jakarta',
                'gps_samples' => json_encode([
                    ['lat' => $lat - 0.00005, 'lng' => $lng - 0.00004, 'acc' => 25, 't' => now()->copy()->subSeconds(6)->toIso8601String()],
                    ['lat' => $lat + 0.00003, 'lng' => $lng + 0.00002, 'acc' => 20, 't' => now()->copy()->subSeconds(3)->toIso8601String()],
                    ['lat' => $lat, 'lng' => $lng, 'acc' => 22, 't' => now()->toIso8601String()],
                ]),
                'photo_path' => $path,
                'photo_sha256' => str_repeat('a', 64),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame($path, Attendance::where('employee_id', $employee->id)->firstOrFail()->check_in_photo);

        Carbon::setTestNow();
    }
}
