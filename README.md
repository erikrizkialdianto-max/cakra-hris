# CakraHR — HRIS & Payroll

Sistem informasi SDM untuk perusahaan distribusi multi-cabang: data karyawan, absensi,
cuti & lembur dengan approval, sampai payroll bulanan lengkap dengan BPJS dan PPh 21.

Dibuat sebagai **portfolio project** untuk posisi IT & Web Developer (Full Stack),
mengacu pada alur kerja HRIS , dengan implementasi
yang disederhanakan namun berjalan end-to-end.

![Dashboard](docs/screenshots/02-dashboard.png)

## Fitur

| Modul | Kemampuan |
|---|---|
| **Autentikasi & RBAC** | Login custom (tanpa Breeze), 4 role: `admin`, `hr`, `manager`, `employee`, rate-limit login, ganti kata sandi sendiri, reset kata sandi via email, permission granular per modul |
| **Karyawan** | CRUD, pencarian & filter, profil, kontrak kerja, penempatan cabang/departemen/jabatan |
| **Absensi** | Matriks kehadiran bulanan, shift (termasuk lintas hari), keterlambatan otomatis, **absen masuk/pulang mandiri**, input manual, export CSV, PWA mobile (installable, antrean absen offline, khusus HP + anti fake GPS multi-sampel), API mesin fingerprint |
| **Cuti & Izin** | Pengajuan, hitung hari kerja, approval berjenjang, potong saldo cuti, update absensi otomatis |
| **Lembur** | Pengajuan, approval, perhitungan pengali 1,5× / 2× sesuai UU Ketenagakerjaan |
| **Payroll** | Periode draft → diproses → ditutup (immutable), BPJS Kesehatan/JHT/JP/JKK/JKM, PPh 21 TER bulanan + rekonsiliasi Desember, THR & bonus tidak tetap, slip gaji cetak |
| **Laporan** | Headcount per departemen/cabang, rekap absensi, ringkasan biaya payroll, export CSV |
| **Master Data** | Perusahaan, cabang, departemen, jabatan, shift, jenis cuti |
| **Audit Log** | Jejak login, CRUD, approval, proses & tutup payroll |

### Tangkapan layar

| Login | Absensi |
|---|---|
| ![Login](docs/screenshots/01-login.png) | ![Absensi](docs/screenshots/05-attendance.png) |

| Payroll | Slip gaji |
|---|---|
| ![Payroll](docs/screenshots/09-payroll-detail.png) | ![Slip](docs/screenshots/10-payslip.png) |

| Karyawan | Laporan |
|---|---|
| ![Karyawan](docs/screenshots/03-employees.png) | ![Laporan](docs/screenshots/11-reports.png) |

| Dashboard karyawan (absen mandiri) | Keamanan akun |
|---|---|
| ![Dashboard karyawan](docs/screenshots/15-employee-dashboard.png) | ![Keamanan akun](docs/screenshots/16-account-security.png) |

| Absensi mobile (PWA + KPI) | |
|---|---|
| ![Absensi mobile](docs/screenshots/17-mobile-attendance.png) | |

## Stack

- **Laravel 12** (PHP 8.2), Blade + Tailwind CSS 4 + Vite
- **MySQL / MariaDB** (XAMPP)
- **PHPUnit** — 90 test, 347 assertion
- Tanpa package tambahan untuk auth/role; middleware dan service ditulis sendiri

## Peran & hak akses

| Modul | admin | hr | manager | employee |
|---|:--:|:--:|:--:|:--:|
| Dashboard | semua cabang | semua cabang | cabang sendiri | ringkasan pribadi |
| Data karyawan | CRUD | CRUD | lihat cabang sendiri | lihat diri sendiri |
| Absensi | CRUD | CRUD | lihat cabang sendiri | lihat diri sendiri |
| Cuti & lembur | approve | approve | approve cabang sendiri | ajukan |
| Payroll | proses & tutup | proses & tutup | — | slip sendiri |
| Master data | ✓ | ✓ | — | — |
| Pengguna | ✓ | — | — | — |
| Audit log | ✓ | ✓ | — | — |

Pembatasan cabang diterapkan lewat scope `Employee::visibleTo($user)`, bukan hanya di UI.

## Aturan payroll

Semua konstanta regulasi dipusatkan di [`config/hris.php`](config/hris.php):

| Komponen | Tarif | Catatan |
|---|---|---|
| BPJS Kesehatan | 1% karyawan, 4% perusahaan | cap upah **Rp 12.000.000** |
| JHT | 2% karyawan, 3,7% perusahaan | tanpa cap |
| JP | 1% karyawan, 2% perusahaan | cap upah **Rp 10.547.400** |
| JKK | 0,24% – 1,27% perusahaan | mengikuti risiko jabatan |
| JKM | 0,3% perusahaan | — |
| Lembur | 1/173 × upah bulanan | jam ke-1 ×1,5; berikutnya ×2 |
| PPh 21 | progresif 5% / 15% / 25% / 30% / 35% | PTKP per status, biaya jabatan 5% (maks Rp 6 jt/tahun) |

Contoh perhitungan lengkap ada di [`docs/PAYROLL.md`](docs/PAYROLL.md). Alur dan keputusan
teknis ada di [`docs/ARSITEKTUR.md`](docs/ARSITEKTUR.md).

## Menjalankan

Prasyarat: PHP ≥ 8.2, Composer, Node.js, MySQL/MariaDB.

```bash
composer install
cp .env.example .env
php artisan key:generate

# sesuaikan DB_* di .env, lalu:
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

### Menjalankan cepat di Windows

Setelah sekali setup, buka aplikasi cukup **klik dua kali** `mulai-cakrahr.bat` di folder proyek.
Skrip itu memeriksa MySQL, menjalankan `php artisan serve` bila belum jalan, lalu membuka browser.

Data tersimpan di database `cakra_hris` (MySQL XAMPP), jadi tidak hilang saat aplikasi ditutup.
`migrate:fresh --seed` hanya perlu dijalankan bila ingin mengembalikan data demo ke kondisi awal.

Untuk membuka dari HP di jaringan Wi-Fi yang sama:

```powershell
C:\xampp\php\php.exe artisan serve --host=0.0.0.0 --port=8000
```

lalu akses `http://<IP-laptop>:8000` dan izinkan PHP di Windows Firewall (jaringan privat).

### Akun demo

| Email | Role | Password |
|---|---|---|
| `admin@cakrahr.test` | Administrator | `password` |
| `hr@cakrahr.test` | HR / Payroll | `password` |
| `manager@cakrahr.test` | Manager Cabang | `password` |
| `erik@cakrahr.test` | Karyawan | `password` |

Data seed: 1 perusahaan, 4 cabang, 6 departemen, 14 jabatan, 28 karyawan,
±950 absensi, cuti & lembur, serta 1 periode payroll yang sudah diproses.

## Testing

```bash
php artisan test
```

Mencakup:

- Perhitungan lembur, BPJS (termasuk cap), PPh 21 TER + rekonsiliasi Desember, dan PPh 21 progresif setahun
- Proses payroll: hanya karyawan aktif, idempoten saat diproses ulang
- Penguncian periode: periode `closed` tidak bisa diproses lagi
- RBAC: guest, akun nonaktif, employee vs admin, pembatasan cabang manager
- Approval cuti: potong saldo, tandai absensi, tolak lintas cabang
- Absensi: terlambat, pulang cepat, shift lintas hari, absen mandiri dobel
- Validasi cuti: saldo tidak cukup, tanggal bertumpuk, akhir pekan tidak dihitung
- Keamanan akun: ganti kata sandi sendiri dan penolakan sandi lama yang salah

## Struktur kode

```
app/
├── Http/
│   ├── Controllers/      # tipis: validasi + panggil service
│   └── Middleware/       # EnsureRole
├── Models/               # relasi & scope (visibleTo, active)
└── Services/
    ├── PayrollCalculator.php  # murni hitung angka
    ├── PayrollService.php     # transaksi proses & kunci periode
    ├── AttendanceService.php  # keterlambatan dari shift
    └── ActivityLogger.php
database/
├── migrations/           # 5 migrasi domain + tabel bawaan Laravel
└── seeders/              # data demo realistis
docs/
├── ARSITEKTUR.md
├── PAYROLL.md
├── FINGERPRINT.md        # rancangan integrasi mesin absensi biometrik
├── DEMO.md               # skrip demo ±8 menit untuk interview
deploy/                   # Docker production (Azure VM): compose, Dockerfile, Caddy, panduan
├── application/          # HTML sumber + PDF CV & surat lamaran
├── portfolio/            # HTML sumber + PDF portofolio siap cetak
└── screenshots/
scripts/
├── capture-screenshots.mjs
├── build-portfolio.ps1
├── build-application.ps1
└── merge-pdf.py
```

## Batasan (jujur)

- Email notifikasi (reset kata sandi & approval) masih memakai `MAIL_MAILER=log`;
  belum memakai SMTP sungguhan sehingga belum terkirim ke kotak masuk pengguna.
- Integrasi fingerprint fisik: API penerima event perangkat sudah siap, tetapi
  adapter per merk (push ADMS) baru sebatas rancangan di `docs/FINGERPRINT.md`
  dan belum diuji dengan perangkat nyata.
- Notifikasi approval lewat WhatsApp belum terhubung; jalurnya dirancang
  lewat n8n + WAHA (proyek `otomasi-wa`).
- Premi BPJS bagian perusahaan belum diperlakukan sebagai penghasilan bruto
  (gross-up); rekonsiliasi PPh 21 akhir tahun hanya diterapkan di Desember —
  karyawan yang resign di tengah tahun belum diperlakukan khusus.
- Sinkronisasi KPI harian ke BD Workspace membutuhkan `schedule:run` aktif
  di server; backup database terjadwal belum dipasang.

## Rencana pengembangan

1. Adapter ADMS fingerprint + pengujian dengan perangkat nyata.
2. Notifikasi approval via WhatsApp (n8n + WAHA).
3. Rekap pajak 1721-A1 & BPJS siap lapor (CSV/Excel).
4. Aplikasi absensi native dengan deteksi mock-location dan atestasi perangkat.
