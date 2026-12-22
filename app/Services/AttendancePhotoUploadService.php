<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Presigned upload foto absensi mobile ke object storage (R2/S3).
 *
 * Alur: browser HP meminta URL upload sementara → mengunggah foto langsung
 * ke storage → clock-in mengirim photo_path-nya. Server memverifikasi
 * kepemilikan path (prefix per karyawan), keberadaan objek, dan batas
 * ukurannya sebelum menerima path tersebut sebagai bukti foto.
 * Foto base64 lama tetap diterima sebagai fallback (storePhoto di controller).
 */
class AttendancePhotoUploadService
{
    public function diskName(): string
    {
        return (string) config('hris.attendance_security.photo_disk', 'r2');
    }

    public function isConfigured(): bool
    {
        $disk = config('filesystems.disks.'.$this->diskName());

        return $this->diskName() !== '' && ! empty($disk)
            && ! empty($disk['bucket'] ?? null)
            && ! empty($disk['key'] ?? null)
            && ! empty($disk['secret'] ?? null);
    }

    /**
     * @return array{url: string, path: string, expires_at: string}
     */
    public function presignFor(int $employeeId, string $kind): array
    {
        $path = 'attendances/'.$employeeId.'-'.$kind.'-'.now()->format('YmdHis').'-'.Str::random(6).'.jpg';
        $expiresAt = now()->addMinutes(15);

        $url = Storage::disk($this->diskName())->temporaryUploadUrl($path, $expiresAt);
        if (is_array($url)) {
            $url = $url['url'] ?? (string) array_values($url)[0];
        }

        return [
            'url' => $url,
            'path' => $path,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /**
     * Path sah hanya milik karyawan itu sendiri, objek benar-benar ada
     * di storage, dan ukurannya dalam batas yang diizinkan.
     */
    public function verifyReceived(string $path, int $employeeId): bool
    {
        if (! Str::startsWith($path, 'attendances/'.$employeeId.'-')) {
            return false;
        }

        try {
            $disk = Storage::disk($this->diskName());
            if (! $disk->exists($path)) {
                return false;
            }

            $maxBytes = (int) config('hris.attendance_security.photo_max_kb', 2048) * 1024;

            return $disk->size($path) <= $maxBytes;
        } catch (\Throwable) {
            return false;
        }
    }
}
