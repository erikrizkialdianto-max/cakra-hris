<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aturan perhitungan payroll (disederhanakan, mengacu regulasi Indonesia)
    |--------------------------------------------------------------------------
    | Angka mengikuti aturan yang berlaku umum per 2025/2026. Nilai ini
    | dipusatkan di sini agar mudah diaudit dan diperbarui.
    */

    'overtime_divisor' => 173,

    'bpjs' => [
        'kesehatan' => [
            'employee' => 0.01,
            'company' => 0.04,
            'cap' => 12_000_000,
        ],
        'jht' => [
            'employee' => 0.02,
            'company' => 0.037,
        ],
        'jp' => [
            'employee' => 0.01,
            'company' => 0.02,
            'cap' => 10_547_400,
        ],
        'jkm' => 0.003,
        'jkk_default' => 0.0024,
    ],

    // PTKP setahun (UU HPP)
    'ptkp' => [
        'TK/0' => 54_000_000,
        'TK/1' => 58_500_000,
        'TK/2' => 63_000_000,
        'TK/3' => 67_500_000,
        'K/0' => 58_500_000,
        'K/1' => 63_000_000,
        'K/2' => 67_500_000,
        'K/3' => 72_000_000,
    ],

    // Tarif progresif PPh 21 (UU HPP)
    'pph21_brackets' => [
        ['limit' => 60_000_000, 'rate' => 0.05],
        ['limit' => 250_000_000, 'rate' => 0.15],
        ['limit' => 500_000_000, 'rate' => 0.25],
        ['limit' => 5_000_000_000, 'rate' => 0.30],
        ['limit' => PHP_INT_MAX, 'rate' => 0.35],
    ],

    'biaya_jabatan_rate' => 0.05,
    'biaya_jabatan_max' => 6_000_000,

    // Keamanan absensi mandiri (hanya dari HP + anti fake GPS dasar di server)
    'attendance_security' => [
        'require_mobile_user_agent' => true,
        'gps_max_accuracy_meters' => 250,
        'max_future_clock_skew_seconds' => 300,
        'max_captured_age_seconds' => 86400,
        'max_travel_speed_kmh' => 250,
    ],
];
