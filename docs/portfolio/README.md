# Portofolio PDF — CakraHR

Sumber portofolio ada di folder ini:

- `portfolio-cakrahr.html` — layout A4 (4 halaman), memakai screenshot dari `../screenshots/`
- `Portofolio_CakraHR_Erik_Rizki_Aldianto.pdf` — hasil cetak siap dibawa

## Regenerate PDF

Prasyarat: Google Chrome atau Microsoft Edge terpasang.

```powershell
cd C:\Users\EliteBook\cakra-hris
powershell -ExecutionPolicy Bypass -File scripts\build-portfolio.ps1
```

Script akan mencetak HTML ke PDF di folder ini dan menyalinnya ke
`C:\Users\EliteBook\Downloads\Portofolio_Sistem_Erik_Rizki_Aldianto_Cakra_v2.pdf`.

## Edit konten

Semua teks ada di `portfolio-cakrahr.html`. Setelah mengubah teks atau mengganti
screenshot, jalankan ulang script di atas. Beberapa hal yang perlu dijaga:

- Tinggi halaman sudah dikunci A4; jika menambah teks, periksa ulang agar tidak
  menabrak footer.
- Angka yang diklaim harus sesuai database demo dan hasil `php artisan test`.
- Screenshot diambil ulang dengan `node scripts/capture-screenshots.mjs`.
