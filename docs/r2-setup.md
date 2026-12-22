# R2 Setup — Presigned Upload Foto Absensi

Status: bucket `cakrahr-attendance-photos` (APAC) sudah dibuat.
Tinggal satu langkah manual Anda: membuat kredensial akses S3-nya.

## 1. Buat API token R2 di dashboard

1. Buka Cloudflare Dashboard → **R2 Object Storage** → **Overview**.
2. Klik **Manage API Tokens** → **Create API token**.
3. Isi:
   - Token name: `cakrahr-attendance-presigned`
   - Permissions: **Object Read & Write**
   - Bucket: `cakrahr-attendance-photos`
   - TTL: **Forever** (atau rotasi berkala)
4. **Create API Token**. Dashboard menampilkan **Access Key ID** dan
   **Secret Access Key** — simpan keduanya, secret hanya tampil sekali.

## 2. Isi `.env` lokal (jangan commit, jangan bagikan)

```dotenv
R2_ACCOUNT_ID=<account-id-dari-dashboard-Cloudflare>
R2_ACCESS_KEY_ID=<dari dashboard>
R2_SECRET_ACCESS_KEY=<dari dashboard>
R2_BUCKET=cakrahr-attendance-photos
ATTENDANCE_PHOTO_DISK=r2
```

Isi langsung di editor file `.env` di mesin ini — jangan tempel lewat chat.

## 3. Verifikasi

Setelah `.env` terisi:

```bash
php artisan tinker --execute="echo \App\Services\AttendancePhotoUploadService::class;"
curl -X POST http://127.0.0.1:8000/m/absen/photo-url   # dari sesi login HP: harus 200 berisi url+path
curl -s http://127.0.0.1:8000/api/health                 # tetap ok
```

Alur aplikasi setelah aktif: HP meminta `POST /m/absen/photo-url` →
mengunggah foto langsung ke R2 memakai URL presigned (15 menit) →
clock-in mengirim `photo_path`; server memverifikasi kepemilikan path,
keberadaan objek, dan ukuran ≤ 2 MB sebelum menerima. Foto base64 lama
tetap diterima sebagai fallback bila storage belum terkonfigurasi.
