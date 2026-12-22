<?php

namespace App\Http\Requests\Mobile;

/**
 * Validasi absen pulang dari HP (GPS + realisasi KPI).
 * Aturan dipindah apa adanya dari MobileAttendanceController.
 */
class ClockOutRequest extends MobileFormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_accuracy' => ['required', 'numeric', 'min:0', 'max:1000'],
            'captured_at' => ['required', 'date'],
            'gps_samples' => ['required', 'string'],
            'device_timezone' => ['nullable', 'string', 'max:64'],
            'photo' => ['nullable', 'string'],
            'photo_path' => ['nullable', 'string', 'max:255'],
            'photo_sha256' => ['nullable', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/i'],
            'kpi_result' => ['nullable', 'string', 'max:2000'],
            'kpi_achievement_pct' => ['nullable', 'integer', 'between:0,100'],
        ];
    }
}
