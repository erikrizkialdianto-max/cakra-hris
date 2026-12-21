<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class MobilePwaTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_halaman_absen_mobile_memuat_pwa_dan_antrean_offline(): void
    {
        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee);

        $this->actingAs($user)
            ->get(route('mobile.attendance'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('/sw.js', false)
            ->assertSee('cakra-attendance-queue', false)
            ->assertSee('offline-queue', false)
            ->assertSee('btn-install', false)
            ->assertSee('KPI hari ini', false)
            ->assertSee('m\/absen\/status', false)
            ->assertSee('pollStatus', false);
    }

    public function test_manifest_valid_dan_ikon_installable_ada(): void
    {
        $path = public_path('manifest.webmanifest');
        $this->assertFileExists($path);

        $manifest = json_decode(file_get_contents($path), true);
        $this->assertSame('/m/absen', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);

        $sizes = collect($manifest['icons'])->pluck('sizes');
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_ada_dan_menangani_cache(): void
    {
        $path = public_path('sw.js');
        $this->assertFileExists($path);

        $source = file_get_contents($path);
        $this->assertStringContainsString('cakra-pwa-v1', $source);
        $this->assertStringContainsString("addEventListener('fetch'", $source);
        $this->assertStringContainsString("addEventListener('install'", $source);
    }
}
