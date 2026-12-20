# Integrasi Mesin Fingerprint / Absensi Biometrik

Dokumen perancangan: bagaimana mesin absensi fisik (fingerprint, wajah,
atau kartu) dihubungkan ke CakraHR. Belum diimplementasikan karena belum
ada perangkat fisik untuk pengujian — endpoint penerima event-nya sudah
jadi (`POST /api/device-attendances`, lihat `docs/ARSITEKTUR.md` 4c).

## Prinsip

Semua merk mesin bermuara ke satu format event internal:

```json
{ "employee_code": "CGKN-0001", "datetime": "2026-12-20 07:55:00", "type": "in" }
```

Perbedaan antar mesin hanya ada di **pintu masuk** (adapter), bukan di
logika absensi. Adapter bertugas: menerima format khas mesin →
memetakan PIN/ruang lingkup perangkat → memanggil prosesor event yang
sama (`DeviceAttendanceController`), termasuk idempotensi untuk retry
pengiriman mesin.

## KPI diisi di mana?

Mesin fingerprint tidak punya keyboard bebas yang praktis untuk menulis
KPI — dan memang tidak perlu. Pemisahan tugasnya:

- **Mesin** membuktikan kehadiran: siapa, kapan, dan di cabang mana
  (tap sidik jari/wajah). Itu satu-satunya data yang masuk lewat
  adapter.
- **Karyawan** mengisi produktivitas sendiri di halaman mobile/PWA:
  target KPI setelah absen masuk tercatat, realisasi + persentase
  setelah absen pulang tercatat (`POST /m/absen/kpi-target` dan
  `/m/absen/kpi-result`) — berlaku juga bila yang mencatat masuk/pulang
  adalah mesin, bukan HP karyawan.
- **Atasan** menilai dari web (`supervisor-score` di menu Absensi).

Ketiganya bertemu di satu baris `attendances` yang sama per
karyawan per tanggal, jadi rekap KPI tidak peduli kehadiran dicatat
dari mesin, HP, atau input manual HR.

## Tiga pola integrasi

### 1. Push dari mesin (ADMS) — pola yang direkomendasikan

Mesin ZKteco dan sejenisnya dapat dikonfigurasi mengirim data sendiri
secara real-time ke server (protokol ADMS):

1. Di menu mesin: isi alamat server (IPv4/domain + port) milik CakraHR.
2. Mesin melakukan polling perintah ke `GET /iclock/cdata?SN=<serial>`
   dan mengirim log dengan `POST /iclock/cdata?SN=<serial>&table=ATTLOG`,
   badan berisi baris teks per tap, contoh format sederhananya:

   ```text
   1<TAB>2026-12-20 07:55:00<TAB>0<TAB>...
   ```

   Kolom 1 = PIN karyawan di mesin, kolom 2 = tanggal-jam tap,
   kolom berikutnya status dan lapangan lain yang formatnya bervariasi
   per seri mesin.
3. Adapter di Laravel menerjemahkan: PIN → `employee_code` (PIN di mesin
   harus sama dengan `employees.code`, atau ada tabel pemetaan),
   status `0` = masuk / `1` = pulang (dikonfirmasi per model), lalu
   meneruskan ke prosesor event. Mesin menunggu balasan teks `OK`.

Autentikasi jalur ini berbasis nomor seri (`SN`) yang dipetakan ke baris
`attendance_devices` — bukan token header, karena perangkat ADMS lama
tidak bisa disuruh membawa header khusus. Penguatannya: hanya SN
terdaftar yang diterima, server wajib HTTPS (lewat reverse proxy /
Cloudflare Tunnel), dan bila memungkinkan allowlist IP kantor.

Kelebihan: real-time, tanpa software tambahan di kantor, mesin cukup
punya akses internet/VPN ke server. Kekurangan: format ADMS tidak
seragam antar seri/versi firmware — adapter harus diuji per model.

### 2. Pull terjadwal dari server (LAN kantor)

Server (atau satu worker di jaringan kantor) menarik data dari mesin
berkala (mis. tiap 5 menit) lewat SDK vendor:

- ZKteco: SDK resmi (.dll, Windows) atau pustaka Python `pyzk`
  yang berjalan di atas protokol TCP mentah mesin (port 4370).
- Syarat: IP mesin di LAN, kredensial admin/komunikasi mesin,
  jam mesin disinkronkan (NTP) agar waktu tap akurat.

Perintah artisan contoh untuk tahap implementasi:

```bash
php artisan attendance:pull-fingerprints
# didaftarkan ke scheduler: setiap lima menit
```

Kelebihan: tidak perlu membuka akses masuk ke server dari internet.
Kekurangan: server harus satu jaringan dengan mesin; ada jeda sampai
5 menit; SDK vendor mengikat ke sistem operasi tertentu.

### 3. Cloud vendor

Mesin yang terdaftar di cloud pabrikan (mis. ZKBio Cloud untuk ZKteco,
CrossChex Cloud untuk Anviz, Fingerspot Cloud) datanya ditarik lewat
REST API vendor dengan kredensial akun perusahaan:

- tarik berkala (polling) atau terima webhook bila vendor mendukung;
- tidak butuh jaringan lokal sama sekali.

Kelebihan: paling mudah dari sisi jaringan. Kekurangan: bergantung
pada layanan dan harga vendor, ada jeda sinkronisasi cloud, dan data
karyawan berada di pihak ketiga.

## Hal yang harus dikumpulkan sebelum implementasi

| Kebutuhan | Kenapa |
| --- | --- |
| Merk + model + versi firmware mesin | Menentukan pola (ADMS/SDK/cloud) dan format data |
| Akses admin di menu mesin | Mengisi alamat server / kredensial komunikasi |
| Pemetaan PIN mesin ↔ `employees.code` | Mesin menyimpan PIN numerik; CakraHR memakai kode `CGKN-xxxx` |
| Lokasi/cabang penempatan mesin | Menentukan koordinat klasifikasi kantor vs dinas luar |
| Sinkronisasi jam mesin (NTP) | Waktu tap yang meleset membuat keterlambatan salah hitung |
| Jalur jaringan mesin → server | Internet langsung, VPN kantor, atau satu LAN dengan server |

## Keputusan untuk implementasi nanti

1. Mulai dari pola push ADMS bila mesin mendukungnya — real-time dan
   tanpa software perantara; adapter cukup satu endpoint.
2. Event hasil adapter selalu masuk lewat prosesor yang sama dengan
   API perangkat, sehingga aturan duplikat, keterlambatan, dan audit
   konsisten di semua jalur (mobile, mesin, input manual HR).
3. Autentikasi per perangkat (token/SN terdaftar) dan HTTPS wajib —
   endpoint absensi tidak boleh terbuka anonim di internet.
