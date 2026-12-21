<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class QueueMonitorTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    private string $failedId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->failedId = (string) DB::table('failed_jobs')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => '{}',
            'exception' => 'RuntimeException: SMTP server tidak terjangkau di monitor-test',
            'failed_at' => now(),
        ]);
    }

    public function test_admin_melihat_failed_jobs_di_halaman_antrean(): void
    {
        $admin = $this->buildUser('admin', $this->buildEmployee());

        $this->actingAs($admin)->get(route('queue.index'))
            ->assertOk()
            ->assertSee('SMTP server tidak terjangkau di monitor-test')
            ->assertSee('Job gagal');
    }

    public function test_hr_tanpa_izin_logs_ditolak(): void
    {
        $hr = $this->buildUser('hr', $this->buildEmployee(), ['permissions' => ['employees.manage']]);

        $this->actingAs($hr)->get(route('queue.index'))->assertForbidden();
    }

    public function test_karyawan_ditolak(): void
    {
        $staff = $this->buildUser('employee', $this->buildEmployee());

        $this->actingAs($staff)->get(route('queue.index'))->assertForbidden();
    }

    public function test_admin_bisa_menghapus_failed_job(): void
    {
        $admin = $this->buildUser('admin', $this->buildEmployee());

        $this->actingAs($admin)->delete(route('queue.forget', $this->failedId))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('failed_jobs', ['id' => $this->failedId]);
    }
}
