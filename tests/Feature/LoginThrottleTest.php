<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_login_gagal_berulang_akhirnya_dibatasi_429(): void
    {
        $this->buildEmployee();

        $lastStatus = null;
        for ($i = 0; $i < 6; $i++) {
            $lastStatus = $this->post('/login', [
                'email' => 'karyawan@example.com',
                'password' => 'salah-semua',
            ])->status();
        }

        $this->assertSame(429, $lastStatus);
    }
}
