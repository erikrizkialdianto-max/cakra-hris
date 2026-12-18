# Portofolio RPL — CakraHR (Bukti Pendukung Asesmen)

Dokumen ini memetakan klaim pada Matriks Evaluasi Diri RPL S1 Teknologi
Informasi (STIMATA) ke artefak nyata di repository ini, khususnya untuk
mata kuliah yang buktinya perlu diperkuat. Penilaian SKS sepenuhnya berada
pada asesor; dokumen ini hanya indeks bukti.

## Sistem Cerdas (klaim 4 SKS) — bukti otomasi/workflow cerdas

| Bukti | Lokasi |
|---|---|
| Sinkronisasi KPI batch per 100 dengan idempotency key `NIK\|periode` | `app/Services/KpiSyncService.php` |
| Perintah artisan terjadwal `kpi:sync` (batch, `--dry-run`) | `app/Console/Commands/SyncKpiCommand.php` |
| Penjadwalan bulanan otomatis | `routes/console.php` |
| Penilaian atasan (skor 0–100) dalam alur absensi dinas luar | `app/Http/Controllers/AttendanceController.php` |
| Test integrasi sinkronisasi KPI | `tests/Feature/KpiSyncTest.php` |

## Kecerdasan Artifisial (klaim 2 SKS) — bukti pendukung terbatas

Repository ini **tidak** memuat model LLM. Klaim pada mata kuliah ini
ditopang bukti pendukung berupa workflow otomasi berbasis aturan di atas
dan pengalaman integrasi layanan AI pada pekerjaan lain (di luar repo
ini). Bagian ini dinilai apa adanya oleh asesor.

## Etika Profesi (klaim 2 SKS) — bukti audit & keamanan akses

| Bukti | Lokasi |
|---|---|
| Model, service, dan controller audit trail aktivitas | `app/Models/ActivityLog.php`, `app/Services/ActivityLogger.php`, `app/Http/Controllers/ActivityLogController.php` |
| Tangkapan layar audit log & keamanan akun | `docs/screenshots/14-audit-log.png`, `docs/screenshots/16-account-security.png` |
| Test kontrol akses berbasis peran (403 untuk peran tanpa hak) | `tests/Feature/AuthAndAccessTest.php` |

## MK Pilihan Konsentrasi Software Development (klaim 6 SKS @ 2 SKS)

Diperinci menjadi tiga kompetensi terukur dengan artefak berikut:

1. **Pengembangan Web Framework (Laravel, service layer)**
   `app/Services/` (mis. `KpiSyncService`, `ActivityLogger`, service
   absensi/payroll) dan controller di `app/Http/Controllers/`.
2. **Testing & Penjaminan Kualitas**
   `tests/Feature/` — `AttendanceServiceTest`, `AuthAndAccessTest`,
   `KpiSyncTest`, `LeaveValidationTest`, `MobileAttendanceTest`,
   `PayrollCalculatorTest`, `PayrollServiceTest`.
3. **Integrasi & Deployment Lokal**
   Virtual host Apache untuk aplikasi (`php artisan serve`/Apache),
   penjadwalan artisan, dan dokumentasi tangkapan layar menyeluruh
   di `docs/screenshots/` (01-login s.d. 16-account-security).

## Indeks Screenshot Pendukung

`docs/screenshots/` berisi 16 tangkapan layar: login, dashboard,
karyawan, detail karyawan, absensi, cuti, lembur, periode payroll,
detail payroll, slip gaji, laporan, master data, pengguna, audit log,
dashboard karyawan, dan keamanan akun.
