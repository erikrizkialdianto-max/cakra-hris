# Skrip Demo Interview (±8 menit)

Tujuan: menunjukkan bahwa aplikasi **berjalan**, alurnya masuk akal, dan keputusan
teknisnya bisa dijelaskan — bukan sekadar daftar fitur.

## Persiapan

```powershell
cd C:\Users\EliteBook\cakra-hris
C:\xampp\php\php.exe artisan serve
```

Buka `http://127.0.0.1:8000`, login `admin@cakrahr.test` / `password`.
Siapkan juga tab kedua untuk phpMyAdmin (`http://localhost:8081/phpmyadmin`).

## Alur demo

### 1. Dashboard (45 detik)

> "Ini ringkasan operasional HR: headcount aktif, kehadiran hari ini, antrean approval,
> dan biaya payroll terakhir. Angkanya diambil dari database, bukan dummy statis."

Sebutkan bahwa manager hanya melihat cabangnya sendiri — nanti dibuktikan di langkah 5.

### 2. Data karyawan (1 menit)

Buka **Karyawan** → klik satu nama.

> "Profil karyawan menyatukan data pribadi, penempatan, atasan, kontrak, saldo cuti,
> dan riwayat absensi. Gaji pokok dan tunjangan di sini menjadi dasar payroll.
> NIK dibuat otomatis kalau kosong."

### 3. Absensi (1 menit)

Buka **Absensi**.

> "Matriks kehadiran satu bulan. Warna membedakan hadir, terlambat, alpha, dan cuti.
> Keterlambatan dihitung dari jam shift, termasuk shift malam yang melewati tengah malam.
> Data bisa diekspor CSV untuk rekap."

### 4. Cuti & lembur (1,5 menit)

Buka **Cuti & Izin** → setujui satu pengajuan.

> "Approval di sini bukan sekadar ubah status. Saldo cuti otomatis berkurang dan
> tanggal cuti ditandai di absensi, dalam satu transaksi database."

Buka **Lembur**.

> "Lembur memakai pengali UU Ketenagakerjaan: jam pertama 1,5×, berikutnya 2×.
> Hanya yang disetujui yang masuk payroll."

### 5. Absensi mandiri & keamanan akun (1 menit)

Logout, login sebagai `erik@cakrahr.test` / `password`.

> "Karyawan tidak hanya bisa melihat rekap. Di dashboard ada tombol absen masuk dan
> pulang. System mencatat jam, menghitung keterlambatan dari shift, lalu menyimpannya
> ke tabel yang sama dengan rekap HR."

Klik **Absen masuk**, lalu **Absen pulang**.

Halaman ini juga PWA: dapat di-install dari menu browser (ikon CakraHR di layar utama), dan absen saat offline masuk antrean di HP lalu terkirim otomatis begitu online. Absen mandiri memang khusus dari HP — di laptop tombolnya tidak berfungsi dan server menolaknya; GPS dengan akurasi buruk atau titik pulang yang mustahil juga ditolak.

> "Kalau tombol ditekan dua kali, sistem menolak dan tidak membuat baris ganda."

Buka menu **Akun**.

> "Setiap pengguna bisa mengganti kata sandinya sendiri dengan verifikasi kata sandi
> lama. Admin tetap punya reset paksa lewat menu Pengguna."

### 6. Payroll (2 menit) — bagian utama

Login kembali sebagai `admin@cakrahr.test` / `password`, lalu buka **Payroll** → periode **Desember 2026**.

> "Alurnya draft → diproses → ditutup. Januari-November memakai tarif efektif rata-rata (TER) per PP 58/2023;
> Desember direkonsiliasi setahun dengan tarif progresif, dikurangi yang sudah dipotong 11 bulan sebelumnya.
> BPJS memakai cap, lembur hanya yang disetujui. Kalau diproses ulang, data lama dihapus dulu supaya tidak dobel.
> Setelah ditutup, periode dikunci permanen."

Tunjukkan kolom lembur yang terisi dan total beban perusahaan.

Klik **Lihat** pada satu slip.

> "Slip gaji memuat rincian pendapatan, potongan karyawan, dan kontribusi perusahaan.
> Slip Desember menunjukkan penyesuaian PPh 21 setahun, sedangkan slip bulan biasa cukup
> TER x bruto. Bisa langsung dicetak ke PDF."

### 7. Laporan (45 detik)

Buka **Laporan**.

> "Headcount per departemen dan cabang, rekap absensi, dan ringkasan biaya payroll.
> Bisa diekspor CSV."

### 8. Audit & RBAC (45 detik)

Buka **Audit Log**.

> "Semua aksi penting tercatat: login, CRUD, approval, proses payroll. Nama pelaku
> disimpan sebagai snapshot supaya riwayat tetap terbaca."

Logout, login sebagai `manager@cakrahr.test`.

> "Manager hanya melihat karyawan cabangnya. Kalau menebak URL karyawan cabang lain,
> tetap 403 karena pembatasan ada di query scope, bukan cuma menyembunyikan menu."

## Kalau ditanya "kenapa tidak pakai Breeze?"

> "Untuk portfolio ini saya ingin menunjukkan pemahaman alur auth: rate limit login,
> pengecekan akun aktif, audit log, dan redirect. Breeze bagus untuk produksi, tapi
> di sini saya sengaja menulis sendiri agar bisa menjelaskan setiap barisnya."

## Kalau ditanya "apa kekurangannya?"

Jawab jujur:

> "PPh 21 sudah memakai TER bulanan + rekonsiliasi Desember, THR dan bonus sudah bisa diinput per periode, tapi premi perusahaan belum gross-up. Absensi masih manual, belum integrasi fingerprint. Multi-company ada di skema tapi
> belum ada switcher di UI. Reset kata sandi dan email notifikasi approval sudah jalan,
> tapi masih mode log — tinggal SMTP sungguhan."

## Kalau diminta live coding

Kandidat kecil yang aman:

1. Tambah filter status di daftar karyawan (sudah ada — tunjukkan caranya).
2. Tambah kolom "masa kerja" di tabel karyawan (accessor sudah ada).
3. Tambah validasi agar cuti tidak boleh melebihi saldo (controller + test).
4. Tambah test baru untuk PPh 21 di bawah PTKP (sudah ada).

## Checklist sebelum berangkat

- [ ] `php artisan test` hijau
- [ ] Database ter-seed, login demo bisa masuk
- [ ] `npm run build` sudah jalan (aset tidak 404)
- [ ] Laptop terisi, charger dibawa
- [ ] PDF portfolio + CV + surat lamaran tercetak
- [ ] Screenshot cadangan di `docs/screenshots/` kalau server bermasalah
