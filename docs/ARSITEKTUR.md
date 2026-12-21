# Arsitektur CakraHR

Dokumen ini menjelaskan alur request, pembagian tanggung jawab, dan keputusan teknis
yang diambil — termasuk trade-off-nya.

## 1. Lapisan aplikasi

```
Request
  │
  ├─ Middleware web        : session, CSRF, cookie
  ├─ Middleware role       : EnsureRole (admin/hr/manager/employee)
  │
  ├─ Controller            : validasi input, otorisasi konteks, panggil service
  │     └─ Form Request?   : tidak dipakai; validasi inline agar mudah dibaca
  │
  ├─ Service               : aturan bisnis (payroll, absensi, logging)
  │     ├─ PayrollCalculator : fungsi murni, tanpa I/O selain query lembur
  │     ├─ PayrollService    : transaksi DB + idempotensi proses
  │     ├─ AttendanceService : hitung terlambat/pulang cepat dari shift
  │     └─ ActivityLogger    : catat audit
  │
  ├─ Model / Eloquent      : relasi, cast, accessor, scope (visibleTo, active)
  └─ View (Blade)          : presentasi; tanpa query bisnis
```

Prinsipnya: **controller tipis, service tebal, view bodoh**. Perhitungan uang tidak
pernah ditulis di Blade atau controller.

## 2. Otorisasi

Ada dua lapis:

1. **Route middleware** (`role:admin,hr`) untuk menolak akses modul.
2. **Scope data** (`Employee::visibleTo($user)`) untuk membatasi baris yang terlihat:

```php
// app/Models/Employee.php
public function scopeVisibleTo(Builder $query, ?User $user): Builder
{
    if (in_array($user->role, ['admin', 'hr'])) return $query;
    if ($user->role === 'manager' && $user->employee?->branch_id) {
        return $query->where('branch_id', $user->employee->branch_id);
    }
    return $query->whereKey($user->employee_id);
}
```

Konsekuensinya, manager yang menebak ID karyawan cabang lain tetap mendapat 403
karena `EmployeeController@show` memeriksa ulang lewat scope yang sama.

Di atas role ada permission granular per modul (`permission:*`, 10 kunci
di `config/hris.php`). Defaultnya mengikuti role saat ini, tetapi admin
dapat memberi pengguna izin khusus lewat halaman Pengguna
(`users.permissions`); bila daftar itu terisi, isinya menggantikan
default role sepenuhnya. Admin selalu dianggap penuh agar tidak
terkunci dari sistemnya sendiri. Perusahaan aktif dipilih lewat
switcher topbar (`users.activeCompanyId()`, disimpan di session) dan
diterapkan di scope `visibleTo` — semua daftar berbasis karyawan
otomatis mengikuti perusahaan aktif; admin/HR dapat beralih antar
perusahaan, manager/karyawan hanya milik cabangnya.

Pengecekan tambahan yang tidak cukup di middleware:

- Karyawan hanya boleh melihat slip gajinya sendiri.
- HR tetap tidak bisa menyetujui cuti miliknya sendiri (dicek di controller).
- Admin tidak bisa menonaktifkan atau menurunkan role akunnya sendiri.

## 3. Alur payroll

```
Periode dibuat (draft)
   │  POST /payroll/{period}/process
   ▼
PayrollService::process()
   ├─ DB::transaction
   ├─ ambil karyawan aktif pada rentang periode
   ├─ hapus payroll lama periode itu (idempoten)
   ├─ PayrollCalculator::compute() per karyawan
   ├─ simpan payroll + rincian komponen
   └─ status = processed, processed_at, processed_by
   │
   │  POST /payroll/{period}/close
   ▼
status = closed  →  process() menolak (RuntimeException)
```

**Kenapa dihapus lalu dihitung ulang?** Payroll adalah data turunan dari absensi dan
lembur. Menyimpan versi lama berisiko double-count. Selama periode belum ditutup,
menghitung ulang aman. Setelah ditutup, data dikunci permanen supaya slip yang sudah
dibagikan tidak berubah.

**Kenapa `processed` dan `closed` dipisah?** HR butuh kesempatan memeriksa hasil
sebelum mengunci. Draft → proses → review → tutup adalah alur kerja nyata, bukan
sekadar status kosmetik.

## 4. Perhitungan absensi

`AttendanceService::apply()` menghitung:

- `late_minutes` = selisih jam masuk aktual vs jam mulai shift.
- `early_out_minutes` = selisih jam pulang aktual vs jam selesai shift.
- Dukungan shift lintas hari (mis. 23.00–07.00) lewat `is_cross_day`.
- Status `present` otomatis menjadi `late` bila ada keterlambatan.

Absensi yang berasal dari cuti diset `leave` dan tidak dihitung terlambat.

### 4b. Absensi mandiri khusus mobile + anti fake GPS

Absen masuk/pulang mandiri hanya diterima dari browser HP / PWA terpasang:
`MobileAttendanceController` menolak User-Agent desktop di server (bukan
sekadar menyembunyikan tombol). Pemeriksaan tambahan yang tersimpan di
kolom `*_gps_accuracy`, `*_captured_at`, dan `*_gps_flags`:

- akurasi GPS > 250 m ditolak;
- waktu tangkap GPS perangkat yang terlalu jauh di masa depan (> 5 menit
  dari waktu server) atau sudah terlalu lama (> 24 jam, mis. antrean
  offline basi) ditolak;
- rangkaian sampel GPS wajib minimal 3 titik selama >= 5 detik; sampel
  terakhir harus dekat dengan koordinat absen;
- loncatan antar-sampel yang mustahil (> 250 km/jam) ditolak — pola khas
  GPS palsu yang "teleport";
- absen pulang yang jaraknya dari titik absen masuk mustahil dicapai
  dalam waktu sesingkat itu (> 250 km/jam) ditolak;
- anomali yang tidak memblokir, tetapi ditandai untuk review HR:
  koordinat identik persis di semua sampel (`static_coordinates`, ciri
  fake GPS statis) dan timezone perangkat tidak cocok dengan bujur
  koordinat (`tz_mismatch`).
- halaman mobile mem-poll `GET /m/absen/status` tiap 20 detik dan saat
  aplikasi dibuka kembali, agar approval atasan/HR langsung terlihat
  tanpa muat ulang manual (muat ulang ditunda saat karyawan mengetik).

Batasan yang diterima secara sadar: User-Agent bisa dipalsukan tool
teknis dan koordinat GPS dari browser web bisa dipalsukan aplikasi mock
location — web API tidak menyediakan flag `isMocked` seperti aplikasi
native. Deteksi mock location yang kuat memerlukan aplikasi Android/iOS
native (mis. Play Integrity / `isFromMockProvider`).

### 4c. API mesin absensi (fingerprint)

Mesin fingerprint/face recognition di kantor mengirim event ke
`POST /api/device-attendances` dengan header `X-Device-Token`. Setiap
mesin adalah baris di `attendance_devices` dengan token yang hanya
tersimpan sebagai hash SHA-256; token polos diterbitkan sekali
(`AttendanceDevice::issueToken`) dan tidak pernah ditampilkan lagi.
Payload berupa satu event `{employee_code, datetime, type?}` atau batch
`{events: [...]}` maks. 100 event. `type` yang kosong berarti otomatis:
belum ada absen masuk = masuk, sesudahnya = pulang.

Event masuk ke tabel absensi yang sama (dihitung terlambat oleh
`AttendanceService`, koordinat dari cabang perangkat). Event yang sama
yang terkirim ulang karena retry mesin dibalas `duplicate` tanpa
mencatat ganda. Token demo lokal diatur lewat `DEVICE_DEMO_TOKEN`
di `.env` dan dibuat oleh `AttendanceDeviceSeeder`. Rancangan
integrasi per merk mesin (push ADMS, pull SDK LAN, cloud vendor) ada di
[`docs/FINGERPRINT.md`](FINGERPRINT.md).

KPI bulanan dibentuk `KpiSyncService` sebagai batch JSON
(`source_system`, `periode`, `batch`, `data[]` dengan
`idempotency_key` per karyawan-periode) dan dapat diunduh manual dari
halaman Laporan atau dikirim langsung ke BD Workspace
(`KPI_SYNC_URL` + Bearer `KPI_SYNC_TOKEN`) lewat tombol
"Kirim ke BD Workspace" — respons per batch dicatat dan kegagalan
tidak menghentikan batch lain. Bila `KPI_SYNC_AUTO_PUSH=true`,
penutupan periode payroll otomatis ikut mengirim KPI bulan itu
(kegagalan sinkron hanya dilaporkan, tidak membatalkan penutupan).
Di sisi BD Workspace, endpoint `/api/kpi-sync` memvalidasi token lalu
menulis baris ke tab `KPI_CakraHR` di Google Sheet (upsert per
`idempotency_key`, kolom `UpdatedAt` WIB) — jadi web BD adalah
perantara validasi, penyimpanannya di Sheet. Jadwal harian
(`kpi-sync-daily`, 17:30) mengirim KPI bulan berjalan agar progres
harian terlihat, ditambah sync final tiap tanggal 1 untuk bulan
sebelumnya.

## 5. Audit log

Setiap aksi penting memanggil `ActivityLogger::log(action, entity, id, detail)`.
Tabel `activity_logs` menyimpan `actor_name` (snapshot) selain `user_id`, supaya
riwayat tetap terbaca meskipun akun dihapus atau diganti nama.

Yang dicatat: login/logout, CRUD karyawan & kontrak, absensi, pengajuan/approval cuti
dan lembur, proses/tutup payroll, perubahan master data, dan perubahan akun.

## 6. Keputusan & trade-off

| Keputusan | Alasan | Konsekuensi |
|---|---|---|
| Auth custom, tanpa Breeze | Mengontrol alur login, rate limit, dan audit | Reset kata sandi memakai broker Laravel + email; SMTP sungguhan perlu diset di production (`MAIL_MAILER=log` hanya untuk demo) |
| Role sebagai kolom `users.role` | Cukup untuk 4 peran; sederhana | Permission granular per modul di atas role (`permission:*`), default per role di `config/hris.php` dan bisa dioverride per pengguna (`users.permissions`); admin selalu penuh agar tidak terkunci |
| Scope cabang di model | Satu sumber kebenaran untuk semua query | Semua query harus lewat scope |
| Payroll dihitung ulang, bukan disimpan sebagai draft | Menghindari data basi | Proses ulang O(n) per periode |
| Rincian payroll disimpan per komponen | Slip gaji historis tetap akurat | Tabel detail lebih besar |
| Tailwind 4 via Vite | Build modern, tanpa CDN | Perlu `npm run build` saat deploy |
| Redis (predis) untuk cache/session/queue | Antrean email & notifikasi jalan di worker terpisah (`queue:work`), cache/session siap multi-proses | Lokal: redis-server dijalankan terpisah (di mesin demo ini lewat WSL); production wajib password + persistence |

## 7. Skema data inti

```mermaid
erDiagram
    companies ||--o{ branches : punya
    companies ||--o{ departments : punya
    branches ||--o{ employees : menempatkan
    departments ||--o{ employees : menaungi
    positions ||--o{ employees : menjabat
    employees ||--o{ contracts : menandatangani
    employees ||--o{ attendances : absen
    employees ||--o{ leave_requests : mengajukan
    employees ||--o{ overtime_requests : lembur
    employees ||--o{ payrolls : digaji
    payroll_periods ||--o{ payrolls : berisi
    payrolls ||--o{ payroll_details : merinci
    leave_types ||--o{ leave_requests : mengklasifikasi
    shifts ||--o{ attendances : mengatur
    users ||--o| employees : terhubung
```

## 8. Pengujian

Test memakai SQLite in-memory (`phpunit.xml`) supaya cepat dan tidak menyentuh
database demo. Yang diuji adalah aturan, bukan markup:

- `PayrollCalculatorTest` — angka BPJS, cap, lembur, PPh 21, PTKP.
- `PayrollServiceTest` — idempotensi, karyawan aktif, penguncian periode.
- `AttendanceServiceTest` — terlambat, pulang cepat, shift lintas hari, absen mandiri.
- `LeaveValidationTest` — saldo cuti, tanggal bertumpuk, akhir pekan.
- `AuthAndAccessTest` — login, akun nonaktif, RBAC, scope cabang, slip pribadi,
  ganti kata sandi.
