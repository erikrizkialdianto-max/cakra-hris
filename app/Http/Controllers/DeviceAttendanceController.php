<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceDevice;
use App\Models\Employee;
use App\Services\ActivityLogger;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceAttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service) {}

    /**
     * Terima event absensi dari mesin fingerprint/device.
     * Auth: header X-Device-Token (atau Authorization: Bearer) berisi token
     * perangkat; yang tersimpan di database hanya hash SHA-256-nya.
     * Payload tunggal {employee_code, datetime, type?} atau batch {events: [...]}.
     * Event duplikat (retry mesin) dibalas status "duplicate", bukan tercatat ganda.
     */
    public function store(Request $request): JsonResponse
    {
        $plainToken = $request->header('X-Device-Token')
            ?? ($request->bearerToken() ?: '');

        $device = $plainToken ? AttendanceDevice::findByToken($plainToken) : null;

        if (! $device) {
            return response()->json(['message' => 'Token perangkat tidak valid.'], 401);
        }

        $device->forceFill(['last_seen_at' => now()])->save();

        $isBatch = is_array($request->input('events'));
        $events = $isBatch ? $request->input('events') : [[
            'employee_code' => $request->input('employee_code'),
            'datetime' => $request->input('datetime'),
            'type' => $request->input('type'),
        ]];

        if (count($events) > 100) {
            return response()->json(['message' => 'Maksimal 100 event per permintaan.'], 422);
        }

        $results = array_map(fn ($event) => $this->processEvent($device, is_array($event) ? $event : []), $events);

        if ($isBatch) {
            return response()->json(['device' => $device->name, 'results' => $results]);
        }

        $result = $results[0];
        $httpStatus = match ($result['status']) {
            'created' => 201,
            'duplicate' => 200,
            'employee_not_found' => 404,
            default => 422,
        };

        return response()->json($result, $httpStatus);
    }

    private function processEvent(AttendanceDevice $device, array $event): array
    {
        $code = trim((string) ($event['employee_code'] ?? ''));

        if ($code === '' || empty($event['datetime'])) {
            return ['employee_code' => $code, 'status' => 'invalid', 'message' => 'employee_code dan datetime wajib diisi.'];
        }

        try {
            $datetime = Carbon::parse($event['datetime']);
        } catch (\Throwable) {
            return ['employee_code' => $code, 'status' => 'invalid', 'message' => 'Format datetime tidak valid.'];
        }

        $employee = Employee::with('branch')->where('code', $code)->first();
        if (! $employee) {
            return ['employee_code' => $code, 'status' => 'employee_not_found', 'message' => 'Kode karyawan tidak ditemukan.'];
        }

        $date = $datetime->toDateString();
        $time = $datetime->format('H:i');

        $attendance = Attendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', $date)
            ->first();

        if ($attendance && $attendance->status === 'leave') {
            return $this->result($employee, 'error', 'Karyawan tercatat cuti/izin pada tanggal ini.', $attendance);
        }

        $type = $event['type'] ?? null;
        if ($type !== null && ! in_array($type, ['in', 'out'], true)) {
            return $this->result($employee, 'invalid', 'type harus "in" atau "out".', $attendance);
        }
        $type ??= (! $attendance || ! $attendance->check_in) ? 'in' : 'out';

        $attendance ??= new Attendance([
            'employee_id' => $employee->id,
            'attendance_date' => $date,
        ]);

        if ($type === 'in' && $attendance->check_in) {
            return $this->result($employee, 'duplicate', 'Absen masuk sudah tercatat.', $attendance);
        }
        if ($type === 'out' && ! $attendance->check_in) {
            return $this->result($employee, 'error', 'Belum ada absen masuk untuk tanggal ini.', $attendance);
        }
        if ($type === 'out' && $attendance->check_out) {
            return $this->result($employee, 'duplicate', 'Absen pulang sudah tercatat.', $attendance);
        }

        if (! $attendance->shift_id) {
            $attendance->shift_id = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereNotNull('shift_id')
                ->latest('attendance_date')
                ->value('shift_id');
        }

        $point = $this->devicePoint($device, $employee);
        [$locationType, $approvalStatus] = $this->classify($employee, $point);

        if ($type === 'in') {
            $attendance->check_in = $time;
            $attendance->status = 'present';
            $attendance->location_type = $locationType;
            $attendance->approval_status = $approvalStatus;
            $attendance->check_in_lat = $point['lat'];
            $attendance->check_in_lng = $point['lng'];
        } else {
            $attendance->check_out = $time;
            $attendance->check_out_lat = $point['lat'];
            $attendance->check_out_lng = $point['lng'];
        }

        $attendance->note = $attendance->note ?: 'Mesin absensi: '.$device->name;
        $this->service->apply($attendance);
        $attendance->save();

        ActivityLogger::log(
            $type === 'in' ? 'create' : 'update',
            'attendance',
            $attendance->id,
            "Absen mesin {$device->name} ".($type === 'in' ? 'masuk' : 'pulang')." {$employee->full_name} pukul {$time}",
        );

        return $this->result($employee, 'created', $type === 'in' ? 'Absen masuk tercatat.' : 'Absen pulang tercatat.', $attendance);
    }

    /** Koordinat mesin: cabang perangkat bila ada, jika tidak cabang karyawan. */
    private function devicePoint(AttendanceDevice $device, Employee $employee): array
    {
        $branch = $device->branch_id ? $device->branch : $employee->branch;

        return [
            'lat' => $branch?->latitude !== null ? (float) $branch->latitude : null,
            'lng' => $branch?->longitude !== null ? (float) $branch->longitude : null,
        ];
    }

    private function classify(Employee $employee, array $point): array
    {
        $branch = $employee->branch;

        if (! $branch || $branch->latitude === null || $branch->longitude === null || $point['lat'] === null) {
            return ['kantor', 'approved'];
        }

        $distance = $this->service->haversineMeters($point['lat'], $point['lng'], (float) $branch->latitude, (float) $branch->longitude);

        return ($distance !== null && $distance > ($branch->radius_meters ?? 100))
            ? ['luar_kota', 'pending']
            : ['kantor', 'approved'];
    }

    private function result(Employee $employee, string $status, string $message, ?Attendance $attendance): array
    {
        return [
            'employee_code' => $employee->code,
            'status' => $status,
            'message' => $message,
            'attendance' => $attendance ? [
                'id' => $attendance->id,
                'date' => $attendance->attendance_date?->toDateString(),
                'check_in' => $attendance->check_in,
                'check_out' => $attendance->check_out,
                'status' => $attendance->status,
                'late_minutes' => $attendance->late_minutes,
                'location_type' => $attendance->location_type ?? 'kantor',
                'approval_status' => $attendance->approval_status ?? 'approved',
            ] : null,
        ];
    }
}
