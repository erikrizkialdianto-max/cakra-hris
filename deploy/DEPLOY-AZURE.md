# Deploy Production di Azure VM (Azure for Students)

Satu VM menjalankan semuanya: **CakraHR + MySQL + Redis + queue worker +
scheduler + WAHA + n8n**, dibalik Caddy (HTTPS otomatis Let's Encrypt).
File-nya ada di folder `deploy/` repo ini (`docker-compose.prod.yml`,
`Dockerfile`, `Caddyfile`, `.env.production.example`).

## 1. Aktivasi Azure for Students

1. Buka <https://azure.microsoft.com/en-us/free/students/> → **Get started**
   lalu verifikasi dengan email kampus (STIMATA). Kredit $100 diberikan
   dan dapat diperbarui tiap tahun selama status mahasiswa terverifikasi.
2. Tidak perlu kartu kredit — FAQ resmi Azure for Students mencantumkan:
   *"Free (no credit card required) with a $100 credit"*. Kredit berlaku
   12 bulan dan dapat diperbarui selama status mahasiswa terverifikasi.
   Tetap setel budget alert di portal (Cost Management) agar tidak
   kaget tagihan bila kredit habis.

## 2. Buat VM

1. **Create a virtual machine**: image **Ubuntu Server 24.04 LTS**,
   size **B2s** (2 vCPU / 4 GB — minimum nyaman untuk stack ini;
   lebih kecil dari itu WAHA+n8n akan sesak).
2. Region terdekat: **Southeast Asia (Singapore)** — Indonesia belum
   tersedia di Azure.
3. Autentikasi SSH public key (generate di laptop: `ssh-keygen -t ed25519`).
4. Networking: buka inbound port **22 (SSH, batasi ke IP Anda bila bisa),
   80, 443** dari mana saja.
5. Catat **Public IP** VM, lalu di DNS domain Anda buat A record:
   `app`, `wa`, `n8n` → IP tersebut. Tanpa DNS yang mengarah dulu,
   sertifikat HTTPS Caddy tidak akan terbit.

## 3. Siapkan server sekali saja

SSH ke VM lalu:

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
# logout lalu login SSH lagi agar grup docker aktif
```

## 4. Deploy aplikasi

```bash
git clone https://github.com/erikrizkialdianto-max/cakra-hris.git
cd cakra-hris
cp deploy/.env.production.example .env.production
nano .env.production   # isi domain, password DB/Redis/MySQL, token KPI_SYNC, GEMINI_API_KEY
```

Bangun image dan generate app key (tampilkan sekali, tempel ke `.env.production`):

```bash
docker compose -f deploy/docker-compose.prod.yml build app
docker compose -f deploy/docker-compose.prod.yml run --rm app php artisan key:generate --show
# salin output base64:... ke APP_KEY= di .env.production
```

Jalankan semua service:

```bash
docker compose -f deploy/docker-compose.prod.yml up -d
docker compose -f deploy/docker-compose.prod.yml ps
```

Verifikasi: `https://app.<domain>` (login), `https://wa.<domain>`
(dashboard WAHA), `https://n8n.<domain>` (editor n8n).

## 5. Hubungkan WhatsApp & workflow

1. Di dashboard WAHA buat session `default`, scan QR dengan nomor bot khusus.
2. Di n8n buat akun owner, import `n8n-workflow-wa-daily-summary.json`
   dari proyek `otomasi-wa`, lalu **aktifkan** workflow.
3. Sesuaikan node pengirim di workflow: URL WAHA dari
   `http://localhost:3000/...` menjadi `http://waha:3000/...`
   (nama service di jaringan Docker).
4. Set webhook session WAHA ke n8n dan isi `WA_GROUP_ID` di `.env.production`,
   lalu `docker compose -f deploy/docker-compose.prod.yml up -d n8n`.

Detail pola integrasinya ada di `docs/FINGERPRINT.md` dan README proyek
`otomasi-wa`.

## 6. Operasional harian

| Kebutuhan | Perintah |
| --- | --- |
| Lihat log aplikasi | `docker compose -f deploy/docker-compose.prod.yml logs -f app worker` |
| Lihat failed jobs | halaman **Antrean Gagal** di aplikasi, atau `... exec app php artisan queue:failed` |
| Update aplikasi | `git pull` lalu `... up -d --build app worker scheduler` |
| Backup database | `... exec mysql mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" cakrahr > backup.sql` (jadwalkan dengan cron host) |
| Cek kesehatan | `... ps` — semua service harus `Up` |

## Biaya setelah kredit habis

B2s Linux PAYG berkisar ±US$30/bulan. Bila kredit $100 habis, pilihan
sadari anggarannya: turunkan beban (matikan WAHA/n8n di luar jam kerja),
atau pindah ke Lightsail (paket tetap lebih murah untuk RAM kecil).
Jangan lupa set budget alert agar VM tidak diam-diam berbayar.
