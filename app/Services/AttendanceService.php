<?php

namespace App\Services;

use App\Models\Attendance;
use Carbon\Carbon;

class AttendanceService
{
    /**
     * Jarak dua titik koordinat dalam meter (rumus Haversine).
     * Mengembalikan null bila salah satu koordinat tidak tersedia.
     */
    public function haversineMeters(?float $lat1, ?float $lng1, ?float $lat2, ?float $lng2): ?float
    {
        if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) {
            return null;
        }

        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /**
     * Hitung menit terlambat / pulang cepat berdasarkan shift.
     * Status "present" otomatis berubah menjadi "late" bila melewati jam masuk.
     */
    public function apply(Attendance $attendance): Attendance
    {
        $shift = $attendance->shift;

        if (in_array($attendance->status, ['absent', 'leave', 'holiday', 'off'], true)) {
            $attendance->check_in = null;
            $attendance->check_out = null;
            $attendance->late_minutes = 0;
            $attendance->early_out_minutes = 0;

            return $attendance;
        }

        if (! $shift || ! $attendance->check_in) {
            $attendance->late_minutes = 0;
            $attendance->early_out_minutes = 0;

            return $attendance;
        }

        $date = Carbon::parse($attendance->attendance_date)->toDateString();
        $start = Carbon::parse($date.' '.$shift->start_time);
        $end = Carbon::parse($date.' '.$shift->end_time);

        if ($shift->is_cross_day || $shift->end_time < $shift->start_time) {
            $end->addDay();
        }

        $checkIn = Carbon::parse($date.' '.$attendance->check_in);
        if ($shift->is_cross_day && $attendance->check_in < $shift->start_time) {
            $checkIn->addDay();
        }

        $late = (int) max(0, $start->diffInMinutes($checkIn, false));
        $attendance->late_minutes = $late;

        if ($attendance->check_out) {
            $checkOut = Carbon::parse($date.' '.$attendance->check_out);
            if ($checkOut->lt($checkIn)) {
                $checkOut->addDay();
            }
            $attendance->early_out_minutes = (int) max(0, $checkOut->diffInMinutes($end, false));
        } else {
            $attendance->early_out_minutes = 0;
        }

        if ($attendance->status === 'present' && $late > 0) {
            $attendance->status = 'late';
        } elseif ($attendance->status === 'late' && $late === 0) {
            $attendance->status = 'present';
        }

        return $attendance;
    }
}
