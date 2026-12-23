<?php

namespace App\Http\Controllers;

use App\Http\Requests\Mobile\ClockInRequest;
use App\Http\Requests\Mobile\ClockOutRequest;
use App\Http\Requests\Mobile\UpdateKpiResultRequest;
use App\Http\Requests\Mobile\UpdateKpiTargetRequest;
use App\Models\Attendance;
use App\Services\ActivityLogger;
use App\Services\AttendancePhotoUploadService;
use App\Services\AttendanceService;
use App\Services\EmailNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MobileAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $service,
        private readonly EmailNotifier $notifier,
        private readonly AttendancePhotoUploadService $photoUploads,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $employee = $request->user()->employee;

        if (! $employee) {
            return redirect()->route('attendance.index')
                ->withErrors(['attendance' => 'Akun Anda belum terhubung ke data karyawan.']);
        }

        $employee->loadMissing('branch');

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        return view('attendance.mobile', compact('employee', 'attendance'));
    }

    /**
     * Status absen hari ini untuk polling halaman mobile: halaman memeriksa
     * berkala agar perubahan dari sisi atasan/HR (approval dinas luar)
     * langsung tampil tanpa muat ulang manual.
     */
    public function status(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $attendance = $employee
            ? Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', now()->toDateString())
                ->first()
            : null;

        return response()->json([
            'check_in' => $attendance?->check_in,
            'check_out' => $attendance?->check_out,
            'status' => $attendance?->status,
            'location_type' => $attendance?->location_type ?? 'kantor',
            'approval_status' => $attendance?->approval_status ?? 'approved',
        ]);
    }

    /**
     * Minta URL upload sementara untuk foto absensi (presigned PUT ke R2).
     * Browser HP mengunggah langsung ke storage, lalu mengirim
     * photo_path-nya bersama clock-in/out.
     */
    public function photoUploadUrl(Request $request): JsonResponse
    {
        if ($guard = $this->guardMobileDevice($request)) {
            return response()->json(['attendance' => 'Absen mandiri hanya bisa dilakukan dari HP.'], 422);
        }

        $employee = $request->user()->employee;
        if (! $employee) {
            return response()->json(['attendance' => 'Akun Anda belum terhubung ke data karyawan.'], 422);
        }

        if (! $this->photoUploads->isConfigured()) {
            return response()->json(['message' => 'Storage foto belum dikonfigurasi (R2). Hubungi admin.'], 503);
        }

        $kind = $request->input('kind') === 'out' ? 'out' : 'in';

        return response()->json($this->photoUploads->presignFor($employee->id, $kind));
    }

    /**
     * Foto dari presigned upload (photo_path terverifikasi) didahulukan;
     * fallback lama: foto base64 yang disimpan server.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolvePhoto(array $data, string $kind, int $employeeId): ?string
    {
        $path = $data['photo_path'] ?? null;
        if (is_string($path) && $path !== '') {
            return $this->photoUploads->verifyReceived($path, $employeeId) ? $path : null;
        }

        return $this->storePhoto($data['photo'] ?? null, $kind, $employeeId);
    }

    public function clockIn(ClockInRequest $request): RedirectResponse
    {
        if ($guard = $this->guardMobileDevice($request)) {
            return $guard;
        }

        $data = $request->validated();

        if ($gpsError = $this->gpsSecurityError($data)) {
            return back()->withInput()->withErrors(['attendance' => $gpsError]);
        }

        [$sampleError, $gpsFlags] = $this->validateGpsSamples($data);
        if ($sampleError) {
            return back()->withInput()->withErrors(['attendance' => $sampleError]);
        }

        $employee = $request->user()->employee;
        if (! $employee) {
            return back()->withErrors(['attendance' => 'Akun Anda belum terhubung ke data karyawan.']);
        }

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first() ?? new Attendance([
                'employee_id' => $employee->id,
                'attendance_date' => now()->toDateString(),
            ]);

        if ($attendance->check_in) {
            return back()->withErrors(['attendance' => 'Anda sudah absen masuk hari ini pukul '.$attendance->check_in.'.']);
        }

        if ($attendance->status === 'leave') {
            return back()->withErrors(['attendance' => 'Hari ini Anda tercatat cuti/izin.']);
        }

        [$locationType, $approvalStatus] = $this->classifyLocation($employee, (float) $data['latitude'], (float) $data['longitude']);

        if ($locationType === 'luar_kota' && empty($data['note'] ?? null)) {
            return back()->withErrors(['attendance' => 'Anda di luar radius kantor. Isi tujuan dinas luar terlebih dahulu.'])
                ->withInput();
        }

        if (! $attendance->shift_id) {
            $attendance->shift_id = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereNotNull('shift_id')
                ->latest('attendance_date')
                ->value('shift_id');
        }

        $attendance->check_in = now()->format('H:i');
        $attendance->status = 'present';
        $attendance->location_type = $locationType;
        $attendance->approval_status = $approvalStatus;
        $attendance->check_in_lat = $data['latitude'];
        $attendance->check_in_lng = $data['longitude'];
        $attendance->check_in_gps_accuracy = $data['gps_accuracy'];
        $attendance->check_in_captured_at = $data['captured_at'];
        $attendance->check_in_gps_flags = $gpsFlags ?: null;
        $attendance->check_in_photo = $this->resolvePhoto($data, 'in', $employee->id);
        $attendance->kpi_target_in = $data['kpi_target'] ?? null;
        if ($locationType === 'luar_kota') {
            $attendance->note = $data['note'];
        }
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log('create', 'attendance', $attendance->id, "Absen mobile masuk {$employee->full_name} ({$locationType}, {$approvalStatus}) pukul {$attendance->check_in}");

        if ($locationType === 'luar_kota') {
            $this->notifier->notifyApprovers(
                $employee->branch_id,
                'Absen dinas luar baru — '.$employee->full_name,
                'Absen dinas luar baru menunggu approval',
                [
                    'Nama karyawan: '.$employee->full_name,
                    'Tanggal: '.$attendance->attendance_date->format('d/m/Y').' pukul '.$attendance->check_in.'.',
                    'Tujuan dinas: '.($attendance->note ?: '-'),
                    'Koordinat: '.$attendance->check_in_lat.', '.$attendance->check_in_lng.'.',
                ],
                route('attendance.index'),
            );
        }

        $message = $locationType === 'luar_kota'
            ? 'Absen dinas luar tercatat pukul '.$attendance->check_in.' — menunggu approval atasan.'
            : 'Absen masuk tercatat pukul '.$attendance->check_in.'.';

        return back()->with('success', $message);
    }

    public function clockOut(ClockOutRequest $request): RedirectResponse
    {
        if ($guard = $this->guardMobileDevice($request)) {
            return $guard;
        }

        $data = $request->validated();

        if ($gpsError = $this->gpsSecurityError($data)) {
            return back()->withInput()->withErrors(['attendance' => $gpsError]);
        }

        [$sampleError, $gpsFlags] = $this->validateGpsSamples($data);
        if ($sampleError) {
            return back()->withInput()->withErrors(['attendance' => $sampleError]);
        }

        $employee = $request->user()->employee;
        if (! $employee) {
            return back()->withErrors(['attendance' => 'Akun Anda belum terhubung ke data karyawan.']);
        }

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        if (! $attendance || ! $attendance->check_in) {
            return back()->withErrors(['attendance' => 'Belum ada absen masuk hari ini.']);
        }

        if ($travelError = $this->impossibleTravelError($request, $attendance, (float) $data['latitude'], (float) $data['longitude'])) {
            return back()->withInput()->withErrors(['attendance' => $travelError]);
        }

        if ($attendance->check_out) {
            return back()->withErrors(['attendance' => 'Anda sudah absen pulang hari ini pukul '.$attendance->check_out.'.']);
        }

        $attendance->check_out = now()->format('H:i');
        $attendance->check_out_lat = $data['latitude'];
        $attendance->check_out_lng = $data['longitude'];
        $attendance->check_out_gps_accuracy = $data['gps_accuracy'];
        $attendance->check_out_captured_at = $data['captured_at'];
        $attendance->check_out_gps_flags = $gpsFlags ?: null;
        $attendance->check_out_photo = $this->resolvePhoto($data, 'out', $employee->id);
        $attendance->kpi_result_out = $data['kpi_result'] ?? null;
        // Belum dinilai != capaian 0: biarkan null agar tidak meracuni rata-rata.
        $attendance->kpi_achievement_pct = isset($data['kpi_achievement_pct']) && $data['kpi_achievement_pct'] !== null && $data['kpi_achievement_pct'] !== ''
            ? (int) $data['kpi_achievement_pct']
            : null;
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log('update', 'attendance', $attendance->id, "Absen mobile pulang {$employee->full_name} pukul {$attendance->check_out}");

        return back()->with('success', 'Absen pulang tercatat pukul '.$attendance->check_out.'.');
    }

    /**
     * KPI diisi terpisah dari pencatatan kehadiran. Mesin fingerprint hanya
     * membuktikan hadir (waktu + identitas); target dan realisasi KPI adalah
     * input produktivitas yang diisi karyawan di halaman mobile — termasuk
     * saat absen masuk/pulang dicatat mesin, bukan oleh karyawan di HP.
     */
    public function updateKpiTarget(UpdateKpiTargetRequest $request): RedirectResponse
    {
        if ($guard = $this->guardMobileDevice($request)) {
            return $guard;
        }

        $data = $request->validated();

        $attendance = $this->todayAttendance($request);
        if (! $attendance || ! $attendance->check_in) {
            return back()->withErrors(['attendance' => 'Isi target KPI setelah absen masuk tercatat.']);
        }

        $attendance->update(['kpi_target_in' => $data['kpi_target']]);
        ActivityLogger::log('update', 'attendance', $attendance->id, 'Isi target KPI harian');

        return back()->with('success', 'Target KPI hari ini disimpan.');
    }

    public function updateKpiResult(UpdateKpiResultRequest $request): RedirectResponse
    {
        if ($guard = $this->guardMobileDevice($request)) {
            return $guard;
        }

        $data = $request->validated();

        $attendance = $this->todayAttendance($request);
        if (! $attendance || ! $attendance->check_out) {
            return back()->withErrors(['attendance' => 'Isi realisasi KPI setelah absen pulang tercatat.']);
        }

        $attendance->update([
            'kpi_result_out' => $data['kpi_result'],
            'kpi_achievement_pct' => isset($data['kpi_achievement_pct']) && $data['kpi_achievement_pct'] !== null && $data['kpi_achievement_pct'] !== ''
                ? (int) $data['kpi_achievement_pct']
                : $attendance->kpi_achievement_pct,
        ]);
        ActivityLogger::log('update', 'attendance', $attendance->id, 'Isi realisasi KPI harian');

        return back()->with('success', 'Realisasi KPI disimpan.');
    }

    private function todayAttendance(Request $request): ?Attendance
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Akun Anda belum terhubung ke data karyawan.');

        return Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();
    }

    /**
     * Absensi mandiri hanya dari HP. Browser desktop ditolak di server,
     * bukan sekadar disembunyikan tampilannya. User-Agent bisa dipalsukan
     * tool teknis, jadi ini penghalang praktis — bukan jaminan absolut.
     */
    private function guardMobileDevice(Request $request): ?RedirectResponse
    {
        if (! config('hris.attendance_security.require_mobile_user_agent', true)) {
            return null;
        }

        if ($this->isMobileRequest($request)) {
            return null;
        }

        return back()->withErrors(['attendance' => 'Absen mandiri hanya bisa dilakukan dari HP. Buka halaman ini lewat browser HP atau aplikasi CakraHR yang terpasang.']);
    }

    private function isMobileRequest(Request $request): bool
    {
        if ($request->header('Sec-CH-UA-Mobile') === '?1') {
            return true;
        }

        return (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile/i', (string) $request->userAgent());
    }

    /**
     * Anti fake GPS dasar yang bisa diverifikasi server:
     * akurasi sinyal terlalu buruk, atau waktu tangkap GPS perangkat
     * janggal (terlalu jauh di masa depan / terlalu lama tertunda).
     * Absen offline yang terkirim belakangan masih lolos selama < 24 jam.
     */
    private function gpsSecurityError(array $data): ?string
    {
        $config = config('hris.attendance_security');
        $accuracy = (float) $data['gps_accuracy'];

        if ($accuracy > (float) $config['gps_max_accuracy_meters']) {
            return 'Akurasi GPS terlalu rendah (±'.round($accuracy).' m). Dekati area terbuka lalu coba lagi.';
        }

        $capturedAt = Carbon::parse($data['captured_at']);
        if ($capturedAt->gt(now()->addSeconds((int) $config['max_future_clock_skew_seconds']))) {
            return 'Waktu GPS di perangkat Anda tidak cocok dengan waktu server. Periksa pengaturan tanggal/jam HP.';
        }
        if ($capturedAt->lt(now()->subSeconds((int) $config['max_captured_age_seconds']))) {
            return 'Data GPS terlalu lama tertunda. Buka halaman absen saat online lalu coba lagi.';
        }

        return null;
    }

    /**
     * Validasi rangkaian sampel GPS (beberapa titik selama beberapa detik):
     * - minimal 3 sampel dengan rentang waktu >= 5 detik;
     * - tidak ada loncatan antar-sampel yang mustahil (> 250 km/jam);
     * - sampel terakhir harus dekat dengan koordinat yang dikirim.
     * Mengembalikan [pesan-error|null, daftar flag risiko untuk review HR].
     * Flag tidak memblokir absen, tapi tersimpan agar HR bisa menindaklanjuti.
     *
     * @return array{0: ?string, 1: array<int, string>}
     */
    private function validateGpsSamples(array $data): array
    {
        $samples = json_decode((string) ($data['gps_samples'] ?? ''), true);

        if (! is_array($samples) || count($samples) < 3) {
            return ['Sampel GPS belum cukup. Tunggu GPS stabil beberapa detik lalu coba lagi.', []];
        }

        $parsed = [];
        foreach ($samples as $sample) {
            if (! isset($sample['lat'], $sample['lng'], $sample['acc'], $sample['t'])) {
                return ['Format sampel GPS tidak valid. Muat ulang halaman lalu coba lagi.', []];
            }
            try {
                $parsed[] = [
                    'lat' => (float) $sample['lat'],
                    'lng' => (float) $sample['lng'],
                    'acc' => (float) $sample['acc'],
                    't' => Carbon::parse($sample['t']),
                ];
            } catch (\Throwable) {
                return ['Format waktu sampel GPS tidak valid. Muat ulang halaman lalu coba lagi.', []];
            }
        }

        usort($parsed, fn ($a, $b) => $a['t']->lt($b['t']) ? -1 : 1);
        $config = config('hris.attendance_security');
        $spanSeconds = $parsed[0]['t']->diffInSeconds($parsed[count($parsed) - 1]['t']);

        if ($spanSeconds < 5) {
            return ['Sampel GPS terlalu singkat. Tunggu GPS stabil beberapa detik lalu coba lagi.', []];
        }

        $maxSpeed = (float) $config['max_travel_speed_kmh'];
        foreach ($parsed as $index => $sample) {
            if ($sample['acc'] > (float) $config['gps_max_accuracy_meters']) {
                return ['Akurasi GPS terlalu rendah (±'.round($sample['acc']).' m). Dekati area terbuka lalu coba lagi.', []];
            }
            if ($index === 0) {
                continue;
            }
            $previous = $parsed[$index - 1];
            $distance = $this->service->haversineMeters($previous['lat'], $previous['lng'], $sample['lat'], $sample['lng']) ?? 0;
            $dtHours = $previous['t']->diffInSeconds($sample['t']) / 3600;
            if ($dtHours <= 0 && $distance > 50) {
                return ['Sampel GPS berpindah mustahil dalam waktu sesingkat itu. Absen ditolak — hubungi HR bila GPS bermasalah.', []];
            }
            if ($dtHours > 0 && ($distance / 1000) / $dtHours > $maxSpeed) {
                return ['Sampel GPS berpindah mustahil dalam waktu sesingkat itu. Absen ditolak — hubungi HR bila GPS bermasalah.', []];
            }
        }

        $last = $parsed[count($parsed) - 1];
        $lastDistance = $this->service->haversineMeters($last['lat'], $last['lng'], (float) $data['latitude'], (float) $data['longitude']) ?? PHP_INT_MAX;
        if ($lastDistance > 1000) {
            return ['Titik GPS terakhir tidak cocok dengan titik absen. Muat ulang halaman lalu coba lagi.', []];
        }

        $flags = [];
        $distinctPoints = [];
        foreach ($parsed as $sample) {
            $distinctPoints[$sample['lat'].','.$sample['lng']] = true;
        }
        if (count($distinctPoints) === 1) {
            $flags[] = 'static_coordinates';
        }

        $deviceTimezone = $data['device_timezone'] ?? null;
        if ($deviceTimezone && $deviceTimezone !== $this->expectedTimezone((float) $data['longitude'])) {
            $flags[] = 'tz_mismatch';
        }

        return [null, $flags];
    }

    /** Zona waktu perkiraan dari bujur (tiga zona Indonesia) untuk cek kewajaran. */
    private function expectedTimezone(float $longitude): string
    {
        return match (true) {
            $longitude < 119 => 'Asia/Jakarta',
            $longitude <= 131 => 'Asia/Makassar',
            default => 'Asia/Jayapura',
        };
    }

    /**
     * Titik absen pulang yang mustahil dicapai dari titik absen masuk
     * dalam waktu sesingkat itu (loncatan koordinat/fake GPS) ditolak.
     */
    private function impossibleTravelError(Request $request, Attendance $attendance, float $lat, float $lng): ?string
    {
        if ($attendance->check_in_lat === null || $attendance->check_in_lng === null) {
            return null;
        }

        $distanceMeters = $this->service->haversineMeters(
            (float) $attendance->check_in_lat,
            (float) $attendance->check_in_lng,
            $lat,
            $lng,
        );
        if ($distanceMeters === null) {
            return null;
        }

        $checkInAt = Carbon::parse($attendance->attendance_date->toDateString().' '.$attendance->check_in);
        $elapsedHours = $checkInAt->diffInMinutes(now()) / 60;
        if ($elapsedHours <= 0) {
            return null;
        }

        $speedKmh = ($distanceMeters / 1000) / $elapsedHours;
        $maxSpeed = (float) config('hris.attendance_security.max_travel_speed_kmh', 250);

        return $speedKmh > $maxSpeed
            ? 'Lokasi absen pulang tidak masuk akal: berjarak '.round($distanceMeters).' m dari titik absen masuk dalam waktu sesingkat itu. Absen pulang ditolak — hubungi HR bila memang dinas luar/jarak jauh.'
            : null;
    }

    /**
     * Tentukan kantor/luar_kota + status approval dari jarak ke cabang.
     *
     * @return array{0: string, 1: string}
     */
    private function classifyLocation($employee, float $lat, float $lng): array
    {
        $branch = $employee->branch;

        if (! $branch || $branch->latitude === null || $branch->longitude === null) {
            return ['kantor', 'approved'];
        }

        $distance = $this->service->haversineMeters($lat, $lng, (float) $branch->latitude, (float) $branch->longitude);

        if ($distance !== null && $distance > ($branch->radius_meters ?? 100)) {
            return ['luar_kota', 'pending'];
        }

        return ['kantor', 'approved'];
    }

    private function storePhoto(?string $photo, string $kind, int $employeeId): ?string
    {
        if (! $photo || ! Str::startsWith($photo, 'data:image/')) {
            return null;
        }

        $comma = strpos($photo, ',');
        if ($comma === false) {
            return null;
        }

        $binary = base64_decode(substr($photo, $comma + 1), true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return null;
        }

        $path = 'attendances/'.$employeeId.'-'.$kind.'-'.now()->format('YmdHis').'-'.Str::random(6).'.jpg';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }
}
