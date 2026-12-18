<?php

namespace Database\Seeders;

use App\Models\Attendance;
use Illuminate\Database\Seeder;

/**
 * Isi KPI untuk baris absensi lama (sebelum kolom KPI ada).
 * Idempoten: hanya mengisi baris hadir/terlambat yang kpi_target_in-nya masih kosong.
 * Nilai diturunkan deterministik dari employee_id + tanggal agar stabil antar-run.
 */
class KpiBackfillSeeder extends Seeder
{
    private const TARGETS = [
        'IT' => 'Selesaikan tiket tugas dan pengembangan sesuai prioritas sprint',
        'HRGA' => 'Selesaikan proses administrasi SDM dan dukungan operasional kantor',
        'FIN' => 'Selesaikan posting, rekonsiliasi, dan laporan keuangan harian',
        'SALES' => 'Kunjungi outlet sesuai rute dan capai target distribusi harian',
        'WHS' => 'Selesaikan picking, packing, dan pengiriman sesuai manifest',
        'MKT' => 'Jalankan aktivitas promosi dan pantau capaian brand di lapangan',
    ];

    private const TARGET_DEFAULT = 'Selesaikan target tugas harian sesuai arahan atasan';

    private const RESULTS = [
        'Seluruh target utama selesai sesuai rencana',
        'Target utama selesai, ada satu item tertunda ke hari berikutnya',
        'Target selesai sebagian karena antrean pekerjaan yang menumpuk',
        'Target hampir selesai, sisanya dilanjutkan besok pagi',
        'Target selesai dengan catatan perlu tindak lanjut minggu ini',
    ];

    public function run(): void
    {
        Attendance::query()
            ->whereIn('status', ['present', 'late'])
            ->whereNotNull('check_in')
            ->whereNull('kpi_target_in')
            ->with('employee.department')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $seed = crc32($row->employee_id.'|'.$row->attendance_date->toDateString());
                    mt_srand($seed);

                    $pct = $row->status === 'late'
                        ? mt_rand(62, 86) - (int) min(15, $row->late_minutes / 3)
                        : mt_rand(82, 100);
                    $pct = max(40, min(100, $pct));

                    $deptCode = $row->employee?->department?->code;
                    $target = self::TARGETS[$deptCode] ?? self::TARGET_DEFAULT;
                    $result = self::RESULTS[mt_rand(0, count(self::RESULTS) - 1)];

                    $supervisorScore = max(0, min(100, $pct + mt_rand(-5, 5)));

                    $row->update([
                        'kpi_target_in' => $target,
                        'kpi_result_out' => $result,
                        'kpi_achievement_pct' => $pct,
                        'kpi_supervisor_score' => round($supervisorScore, 2),
                    ]);
                }
            });
    }
}
