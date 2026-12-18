# Berkas Lamaran — PT Cakra Guna Karya Nusa

Sumber HTML untuk CV dan surat lamaran, serta PDF hasil cetaknya.

| Berkas | Isi |
|---|---|
| `cv.html` | CV 2 halaman — Arial, aksen biru, mengikuti gaya CV sebelumnya |
| `surat-lamaran.html` | Surat lamaran 1 halaman (A4) |
| `CV_Erik_Rizki_Aldianto.pdf` | Hasil cetak CV |
| `Surat_Lamaran_Erik_Rizki_Aldianto.pdf` | Hasil cetak surat lamaran |
| `Berkas_Lamaran_Cakra_Erik_Rizki_Aldianto.pdf` | Gabungan: surat (1) + CV (2) + portofolio CakraHR (4) = 7 halaman |

## Cetak ulang

```powershell
cd C:\Users\EliteBook\cakra-hris
powershell -ExecutionPolicy Bypass -File scripts\build-application.ps1
```

Script mencetak kedua HTML dengan Chrome/Edge headless, menggabungkannya dengan
`docs/portfolio/Portofolio_CakraHR_Erik_Rizki_Aldianto.pdf`, lalu menyalin hasilnya ke
`Downloads` dengan nama `*_v2.pdf` sekaligus menimpa nama tanpa `v2`.

## Yang perlu dijaga saat mengedit

- **CV harus tetap 2 halaman dan surat 1 halaman.** Halaman dikunci A4; tambahan teks
  bisa mendorong tanda tangan ke halaman baru. Periksa ulang hasil render.
- Angka yang diklaim harus sesuai kondisi nyata: 34 test (122 assertion), 28 karyawan,
  4 cabang, dan aplikasi berjalan di Laravel 12 + MariaDB.
- CakraHR belum punya URL publik; CV menulisnya sebagai "Demo lokal Laravel 12" dan
  surat menyebut siap didemonstrasikan pada sesi wawancara. Jangan menambahkan tautan
  yang belum ada.
- Portofolio yang digabungkan diambil dari `docs/portfolio/`; cetak ulang portofolio
  lebih dulu jika isinya berubah:
  `powershell -ExecutionPolicy Bypass -File scripts\build-portfolio.ps1`
