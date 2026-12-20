<?php

namespace Database\Seeders;

use App\Models\AttendanceDevice;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class AttendanceDeviceSeeder extends Seeder
{
    public function run(): void
    {
        $plainToken = env('DEVICE_DEMO_TOKEN');

        if (! $plainToken) {
            $plainToken = AttendanceDevice::issueToken();
            $this->command?->warn('DEVICE_DEMO_TOKEN kosong di .env — token sementara dibuat: '.$plainToken);
            $this->command?->warn('Simpan token ini sekarang; hanya hash SHA-256 yang tersimpan di database.');
        }

        AttendanceDevice::updateOrCreate(
            ['name' => 'Mesin Sidik Jari Kantor Pusat'],
            [
                'branch_id' => Branch::where('code', 'MAL')->value('id'),
                'token_hash' => AttendanceDevice::hashToken($plainToken),
                'active' => true,
            ],
        );
    }
}
