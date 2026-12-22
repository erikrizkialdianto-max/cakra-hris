<?php

namespace App\Http\Requests\Mobile;

/**
 * Validasi absen masuk dari HP (GPS + foto + KPI target).
 * Aturan dipindah apa adanya dari MobileAttendanceController - perilaku
 * tidak berubah; guard perangkat mobile dijalankan MobileFormRequest.
 */
class ClockInRequest extends MobileFormRequest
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
            'kpi_target' => ['nullable', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
