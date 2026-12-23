<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0f172a">
    <title>Absensi Mobile — CakraHR</title>
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100">
<div class="mx-auto w-full max-w-md px-4 py-5">
    <div class="mb-4 flex items-center gap-3">
        <img src="{{ asset('images/logo.png') }}" alt="Logo PT Cakra Guna Karya Nusa" class="h-11 w-11 rounded-xl object-cover">
        <div>
            <div class="text-base font-bold leading-tight text-slate-900">Absensi Mobile</div>
            <div class="text-xs text-slate-500">{{ $employee->full_name }} &mdash; {{ $employee->branch?->name ?? 'Tanpa cabang' }}</div>
        </div>
        <button type="button" id="btn-install" class="btn-secondary btn-sm ml-auto hidden">Install aplikasi</button>
        <a href="{{ route('attendance.index') }}" class="btn-secondary btn-sm">Web</a>
    </div>

    <div id="offline-queue" class="mb-4 hidden rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800"></div>

    @if(session('success'))
        <div class="alert-success mb-4">✓ <span>{{ session('success') }}</span></div>
    @endif
    @if($errors->any())
        <div class="alert-error mb-4"><span class="font-bold">!</span><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card mb-4">
        <div class="card-body text-sm text-slate-600">
            <div class="font-semibold text-slate-800">{{ now()->isoFormat('dddd, D MMMM Y') }}</div>
            @if($attendance?->check_in)
                Masuk <span class="font-semibold text-slate-800">{{ $attendance->check_in }}</span>
                @if($attendance->check_out)
                    &middot; Pulang <span class="font-semibold text-slate-800">{{ $attendance->check_out }}</span>
                @endif
                &middot; {{ $attendance->location_label }} ({{ $attendance->approval_label }})
                @if($attendance->kpi_target_in)
                    <div class="mt-2 text-xs"><span class="font-semibold">Target hari ini:</span> {{ $attendance->kpi_target_in }}</div>
                @endif
                @if($attendance->kpi_result_out)
                    <div class="mt-1 text-xs"><span class="font-semibold">Realisasi:</span> {{ $attendance->kpi_result_out }} ({{ $attendance->kpi_achievement_pct }}%)</div>
                @endif
                @if($attendance->kpi_supervisor_score !== null)
                    <div class="mt-1 text-xs"><span class="font-semibold">Skor atasan:</span> {{ number_format($attendance->kpi_supervisor_score, 1) }} / 100</div>
                @endif
            @else
                Anda belum absen masuk hari ini.
            @endif
            <div id="gps-info" class="mt-2 text-xs text-slate-500">GPS belum dibaca. Izinkan akses lokasi saat diminta.</div>
            <div id="distance-info" class="mt-1 text-xs font-semibold"></div>
        </div>
    </div>

    @if(! $attendance?->check_in)
        <div class="card mb-4">
            <div class="card-body text-sm text-slate-600">
                <div class="font-semibold text-slate-800">KPI hari ini</div>
                <p class="mt-1">Belum ada absen masuk tercatat. Begitu absen masuk tercatat — dari mesin fingerprint di kantor atau tombol di halaman ini — form <strong>target KPI</strong> muncul tepat di bawah kartu status ini. Setelah absen pulang tercatat, form <strong>realisasi KPI</strong> muncul dengan cara yang sama.</p>
            </div>
        </div>
    @endif

    @if($attendance?->check_in && ! $attendance->check_out && ! $attendance->kpi_target_in)
        <form method="POST" action="{{ route('mobile.kpi-target') }}" class="card mb-4">
            @csrf
            <div class="card-body space-y-3">
                <div>
                    <label class="label">Target kerja hari ini (KPI)</label>
                    <textarea name="kpi_target" rows="2" class="input" placeholder="Contoh: Selesaikan 12 rute distribusi area Malang" required></textarea>
                    <p class="mt-1 text-[11px] text-slate-400">Kehadiran Anda sudah tercatat — lengkapi target KPI di sini, tidak perlu dari mesin absen.</p>
                </div>
                <button type="submit" class="btn-primary w-full">Simpan target KPI</button>
            </div>
        </form>
    @endif

    @if($attendance?->check_out && ! $attendance->kpi_result_out)
        <form method="POST" action="{{ route('mobile.kpi-result') }}" class="card mb-4">
            @csrf
            <div class="card-body space-y-3">
                <div>
                    <label class="label">Realisasi capaian hari ini</label>
                    <textarea name="kpi_result" rows="2" class="input" placeholder="Contoh: 11 dari 12 rute selesai, 1 outlet tutup" required></textarea>
                </div>
                <div>
                    <label class="label">Persentase capaian (%)</label>
                    <input type="number" name="kpi_achievement_pct" min="0" max="100" value="0" class="input">
                </div>
                <button type="submit" class="btn-secondary w-full">Simpan realisasi KPI</button>
            </div>
        </form>
    @endif

    <div class="card mb-4">
        <div class="card-body space-y-3">
            <video id="cam" autoplay playsinline muted class="w-full rounded-xl bg-slate-900"></video>
            <canvas id="snap" class="hidden"></canvas>
            <img id="preview" class="hidden w-full rounded-xl" alt="Foto selfie">
            <div class="flex gap-2">
                <button type="button" id="btn-camera" class="btn-secondary flex-1">📷 Buka kamera</button>
                <button type="button" id="btn-capture" class="btn-primary flex-1" disabled>Ambil foto</button>
            </div>
            <p class="text-[11px] text-slate-400">Foto dikompresi di HP (±50 KB) lalu diunggah langsung ke storage.</p>
            <p id="photo-status" class="text-[11px] text-slate-400"></p>
        </div>
    </div>

    <form method="POST" action="{{ route('mobile.clock-in') }}" class="card mb-4">
        @csrf
        <input type="hidden" name="latitude" class="lat">
        <input type="hidden" name="longitude" class="lng">
        <input type="hidden" name="gps_accuracy" class="gps-acc">
        <input type="hidden" name="captured_at" class="gps-time">
        <input type="hidden" name="gps_samples" class="gps-samples">
        <input type="hidden" name="device_timezone" class="device-tz">
        <input type="hidden" name="photo" class="photo">
        <input type="hidden" name="photo_path" class="photo-path">
        <input type="hidden" name="photo_sha256" class="photo-sha256">
        <div class="card-body space-y-3">
            <div>
                <label class="label">Target kerja hari ini (KPI)</label>
                <textarea name="kpi_target" rows="2" class="input" placeholder="Contoh: Selesaikan 12 rute distribusi area Malang">{{ old('kpi_target') }}</textarea>
            </div>
            <div>
                <label class="label">Tujuan dinas luar <span class="text-slate-400">(wajib bila di luar radius kantor)</span></label>
                <input name="note" value="{{ old('note') }}" class="input" maxlength="255" placeholder="Contoh: Kunjungan outlet Singosari">
            </div>
            <button type="submit" class="btn-primary w-full" @disabled($attendance?->check_in)>Absen masuk</button>
        </div>
    </form>

    <form method="POST" action="{{ route('mobile.clock-out') }}" class="card">
        @csrf
        <input type="hidden" name="latitude" class="lat">
        <input type="hidden" name="longitude" class="lng">
        <input type="hidden" name="gps_accuracy" class="gps-acc">
        <input type="hidden" name="captured_at" class="gps-time">
        <input type="hidden" name="gps_samples" class="gps-samples">
        <input type="hidden" name="device_timezone" class="device-tz">
        <input type="hidden" name="photo" class="photo">
        <input type="hidden" name="photo_path" class="photo-path">
        <input type="hidden" name="photo_sha256" class="photo-sha256">
        <div class="card-body space-y-3">
            <div>
                <label class="label">Realisasi capaian hari ini</label>
                <textarea name="kpi_result" rows="2" class="input" placeholder="Contoh: 11 dari 12 rute selesai, 1 outlet tutup">{{ old('kpi_result') }}</textarea>
            </div>
            <div>
                <label class="label">Persentase capaian (%)</label>
                <input type="number" name="kpi_achievement_pct" min="0" max="100" value="{{ old('kpi_achievement_pct', 0) }}" class="input">
            </div>
            <button type="submit" class="btn-secondary w-full" @disabled(! $attendance?->check_in || $attendance?->check_out)>Absen pulang</button>
        </div>
    </form>
</div>

<script>
    const branchLat = {{ $employee->branch?->latitude !== null ? $employee->branch->latitude : 'null' }};
    const branchLng = {{ $employee->branch?->longitude !== null ? $employee->branch->longitude : 'null' }};
    const branchRadius = {{ (int) ($employee->branch?->radius_meters ?? 100) }};
    const photoUploadUrl = @json(route('mobile.photo-url'));
    const photoKind = @json($attendance?->check_in && ! $attendance?->check_out ? 'out' : 'in');

    function haversineMeters(lat1, lng1, lat2, lng2) {
        const R = 6371000, toRad = d => d * Math.PI / 180;
        const dLat = toRad(lat2 - lat1), dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    // --- GPS ---
    const gpsSamples = [];
    try {
        const tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
        document.querySelectorAll('.device-tz').forEach(el => el.value = tz);
    } catch (e) { /* timezone tidak wajib */ }
    const gpsInfoEl = document.getElementById('gps-info');
    const distanceInfoEl = document.getElementById('distance-info');

    function handleGpsPosition(pos) {
        const { latitude, longitude } = pos.coords;
        document.querySelectorAll('.lat').forEach(el => el.value = latitude.toFixed(7));
        document.querySelectorAll('.lng').forEach(el => el.value = longitude.toFixed(7));
        document.querySelectorAll('.gps-acc').forEach(el => el.value = Math.round(pos.coords.accuracy ?? 0));
        document.querySelectorAll('.gps-time').forEach(el => el.value = new Date().toISOString());
        gpsSamples.push({
            lat: latitude,
            lng: longitude,
            acc: Math.round(pos.coords.accuracy ?? 0),
            t: new Date().toISOString(),
        });
        if (gpsSamples.length > 8) gpsSamples.splice(0, gpsSamples.length - 8);
        document.querySelectorAll('.gps-samples').forEach(el => el.value = JSON.stringify(gpsSamples));
        gpsInfoEl.textContent = `GPS: ${latitude.toFixed(5)}, ${longitude.toFixed(5)} (±${Math.round(pos.coords.accuracy)} m) — sampel ${gpsSamples.length}/3`;
        if (branchLat !== null && branchLng !== null) {
            const dist = haversineMeters(latitude, longitude, branchLat, branchLng);
            if (dist <= branchRadius) {
                distanceInfoEl.textContent = `✓ ${Math.round(dist)} m dari kantor (radius ${branchRadius} m)`;
                distanceInfoEl.className = 'mt-1 text-xs font-semibold text-emerald-600';
            } else {
                distanceInfoEl.textContent = `⚠ ${Math.round(dist)} m dari kantor — di luar radius, akan tercatat dinas luar (pending approval)`;
                distanceInfoEl.className = 'mt-1 text-xs font-semibold text-amber-600';
            }
        }
    }

    function handleGpsError(err) {
        const messages = {
            1: 'Akses lokasi ditolak. Izinkan akses lokasi di pengaturan browser, lalu muat ulang halaman.',
            2: 'GPS tidak tersedia di perangkat ini. Absen mandiri hanya dari HP di area terbuka.',
            3: 'GPS terlalu lama tidak terbaca. Dekati area terbuka lalu coba lagi dari HP.',
        };
        gpsInfoEl.textContent = messages[err.code] || 'GPS gagal dibaca. Absen dari menu web tetap bisa tanpa GPS.';
    }

    const isMobileBrowser = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
    if (!isMobileBrowser) {
        gpsInfoEl.textContent = 'Browser desktop terdeteksi — absen mandiri hanya dari HP. GPS tetap dicoba dibaca di sini, tetapi submit akan ditolak server dari desktop.';
    }

    if ('geolocation' in navigator) {
        navigator.geolocation.watchPosition(handleGpsPosition, handleGpsError, {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 60000,
        });
        // Fallback sekali tanpa akurasi tinggi bila watch belum memberi
        // sampel sama sekali (umum di desktop tanpa GPS bawaan).
        setTimeout(() => {
            if (gpsSamples.length === 0) {
                navigator.geolocation.getCurrentPosition(handleGpsPosition, () => {}, {
                    enableHighAccuracy: false,
                    timeout: 8000,
                    maximumAge: 60000,
                });
            }
        }, 12000);
    } else {
        gpsInfoEl.textContent = 'Browser/perangkat ini tidak mendukung GPS. Absen mandiri hanya dari HP.';
    }

    // --- Kamera + kompresi canvas 480px JPEG 0.7 ---
    const video = document.getElementById('cam');
    const captureBtn = document.getElementById('btn-capture');
    document.getElementById('btn-camera').addEventListener('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = stream;
            captureBtn.disabled = false;
        } catch (e) {
            document.getElementById('gps-info').textContent = 'Kamera tidak dapat dibuka di perangkat/browser ini.';
        }
    });
    captureBtn.addEventListener('click', async () => {
        const canvas = document.getElementById('snap');
        const scale = Math.min(1, 480 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * scale);
        canvas.height = Math.round(video.videoHeight * scale);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
        const dataUrl = canvas.toDataURL('image/jpeg', 0.7);
        // Fallback lama tetap diisi dulu; bila upload presigned berhasil,
        // photo_path menggantikannya dan base64 dikosongkan.
        document.querySelectorAll('.photo').forEach(el => el.value = dataUrl);
        const preview = document.getElementById('preview');
        preview.src = dataUrl;
        preview.classList.remove('hidden');
        video.srcObject?.getTracks().forEach(t => t.stop());
        captureBtn.disabled = true;

        const status = document.getElementById('photo-status');
        const submitButtons = [...document.querySelectorAll('form button[type="submit"]')];
        const wasEnabled = submitButtons.filter(b => !b.disabled);
        wasEnabled.forEach(b => b.disabled = true);
        try {
            const token = document.querySelector('input[name="_token"]')?.value || '';
            const presignRes = await fetch(photoUploadUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'Accept': 'application/json' },
                body: JSON.stringify({ kind: photoKind }),
            });
            if (!presignRes.ok) throw new Error('presign ' + presignRes.status);
            const { url, path } = await presignRes.json();

            const blob = await new Promise(res => canvas.toBlob(res, 'image/jpeg', 0.7));
            const putRes = await fetch(url, { method: 'PUT', body: blob });
            if (!putRes.ok) throw new Error('upload ' + putRes.status);

            let sha256 = '';
            if (window.crypto?.subtle) {
                const digest = await crypto.subtle.digest('SHA-256', await blob.arrayBuffer());
                sha256 = [...new Uint8Array(digest)].map(b => b.toString(16).padStart(2, '0')).join('');
            }
            document.querySelectorAll('.photo-path').forEach(el => el.value = path);
            document.querySelectorAll('.photo-sha256').forEach(el => el.value = sha256);
            document.querySelectorAll('.photo').forEach(el => el.value = '');
            status.textContent = '✓ Foto terunggah ke storage.';
        } catch (e) {
            status.textContent = 'Foto akan dikirim lewat formulir (storage belum terjangkau).';
        } finally {
            wasEnabled.forEach(b => b.disabled = false);
        }
    });
</script>
<script>
    // --- PWA: service worker, prompt install, antrean absen offline ---
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    let deferredInstallPrompt = null;
    const installBtn = document.getElementById('btn-install');
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredInstallPrompt = event;
        installBtn.classList.remove('hidden');
    });
    installBtn.addEventListener('click', async () => {
        if (!deferredInstallPrompt) return;
        deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        installBtn.classList.add('hidden');
    });

    const QUEUE_KEY = 'cakra-attendance-queue';
    const queueBox = document.getElementById('offline-queue');

    const readQueue = () => {
        try { return JSON.parse(localStorage.getItem(QUEUE_KEY)) || []; }
        catch (e) { return []; }
    };
    const writeQueue = (items) => localStorage.setItem(QUEUE_KEY, JSON.stringify(items));

    const renderQueue = () => {
        const items = readQueue();
        if (items.length === 0) {
            queueBox.classList.add('hidden');
            return;
        }
        queueBox.textContent = '📴 Ada ' + items.length + ' absen antre (disimpan di HP). Akan dikirim otomatis begitu online.';
        queueBox.classList.remove('hidden');
    };

    const flushQueue = async () => {
        if (!navigator.onLine) return;
        let items = readQueue();
        if (items.length === 0) return;

        for (const item of [...items]) {
            try {
                const body = new URLSearchParams(item.fields);
                const response = await fetch(item.url, {
                    method: 'POST',
                    body,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'text/html' },
                });
                if (!response.ok && response.status !== 302) throw new Error('HTTP ' + response.status);
                items = items.filter((queued) => queued !== item);
                writeQueue(items);
            } catch (e) {
                break; // tetap antre, coba lagi saat online berikutnya
            }
        }
        renderQueue();
        if (readQueue().length === 0) window.location.reload();
    };

    document.querySelectorAll('form[action*="/m/absen/clock-"]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const first = gpsSamples[0];
            const last = gpsSamples[gpsSamples.length - 1];
            const spanSeconds = (first && last) ? (Date.parse(last.t) - Date.parse(first.t)) / 1000 : 0;
            if (gpsSamples.length < 3 || spanSeconds < 5) {
                event.preventDefault();
                const info = document.getElementById('gps-info');
                if (info) info.textContent = 'GPS belum stabil. Tunggu beberapa detik hingga posisi terbaca, lalu coba lagi.';
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            if (navigator.onLine) return;
            event.preventDefault();
            const fields = {};
            new FormData(form).forEach((value, key) => { fields[key] = value; });
            const queue = readQueue();
            queue.push({ url: form.action, fields, queuedAt: new Date().toISOString() });
            writeQueue(queue);
            renderQueue();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });

    window.addEventListener('online', flushQueue);
    renderQueue();
    flushQueue();

    // --- Sinkron status: approval atasan/HR harus langsung terlihat ---
    // Halaman memeriksa status absen hari ini tiap 20 detik dan setiap
    // aplikasi dibuka kembali; bila berubah, halaman dimuat ulang sekali.
    // Muat ulang ditunda saat karyawan sedang mengetik (tidak hilang).
    let lastKnownStatus = null;
    const pollStatus = async () => {
        if (document.hidden) return;
        try {
            const response = await fetch(@json(route('mobile.status')), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Cache-Control': 'no-store' },
            });
            if (!response.ok) return;
            const current = JSON.stringify(await response.json());
            if (lastKnownStatus === null) {
                lastKnownStatus = current;
                return;
            }
            if (current === lastKnownStatus) return;
            const active = document.activeElement;
            const typing = active && ['TEXTAREA', 'INPUT', 'SELECT'].includes(active.tagName);
            if (typing) return; // coba lagi pada polling berikutnya
            window.location.reload();
        } catch (e) { /* offline: antrean offline yang menangani */ }
    };
    setInterval(pollStatus, 20000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pollStatus();
    });
</script>
</body>
</html>
