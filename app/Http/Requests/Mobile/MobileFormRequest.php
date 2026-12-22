<?php

namespace App\Http\Requests\Mobile;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Base untuk semua request mobile attendance.
 *
 * authorize() menjalankan pemeriksaan yang sama dengan
 * MobileAttendanceController::guardMobileDevice() — dijalankan SEBELUM
 * rules() divalidasi, sehingga urutan penolakan identik seperti sebelumnya:
 * perangkat non-mobile ditolak dengan error kunci "attendance", bukan
 * error validasi field. Guard di controller dipertahankan sebagai lapis kedua.
 */
abstract class MobileFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! config('hris.attendance_security.require_mobile_user_agent', true)) {
            return true;
        }

        if ($this->header('Sec-CH-UA-Mobile') === '?1') {
            return true;
        }

        return (bool) preg_match('/Android|iPhone|iPad|iPod|Mobile/i', (string) $this->userAgent());
    }

    protected function failedAuthorization(): void
    {
        throw ValidationException::withMessages([
            'attendance' => 'Absen mandiri hanya bisa dilakukan dari HP. Buka halaman ini lewat browser HP atau aplikasi CakraHR yang terpasang.',
        ]);
    }

    protected function failedValidation(Validator $validator): void
    {
        parent::failedValidation($validator);
    }
}
