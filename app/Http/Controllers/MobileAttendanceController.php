<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\ActivityLogger;
use App\Services\AttendanceService;
use App\Services\EmailNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MobileAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $service,
        private readonly EmailNotifier $notifier,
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

    public function clockIn(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'string'],
            'kpi_target' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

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
        $attendance->check_in_photo = $this->storePhoto($data['photo'] ?? null, 'in', $employee->id);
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

    public function clockOut(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'photo' => ['nullable', 'string'],
            'kpi_result' => ['nullable', 'string', 'max:2000'],
            'kpi_achievement_pct' => ['nullable', 'integer', 'between:0,100'],
        ]);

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

        if ($attendance->check_out) {
            return back()->withErrors(['attendance' => 'Anda sudah absen pulang hari ini pukul '.$attendance->check_out.'.']);
        }

        $attendance->check_out = now()->format('H:i');
        $attendance->check_out_lat = $data['latitude'];
        $attendance->check_out_lng = $data['longitude'];
        $attendance->check_out_photo = $this->storePhoto($data['photo'] ?? null, 'out', $employee->id);
        $attendance->kpi_result_out = $data['kpi_result'] ?? null;
        $attendance->kpi_achievement_pct = (int) ($data['kpi_achievement_pct'] ?? 0);
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log('update', 'attendance', $attendance->id, "Absen mobile pulang {$employee->full_name} pukul {$attendance->check_out}");

        return back()->with('success', 'Absen pulang tercatat pukul '.$attendance->check_out.'.');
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
