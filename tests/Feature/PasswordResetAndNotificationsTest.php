<?php

namespace Tests\Feature;

use App\Mail\GenericNotificationMail;
use App\Models\LeaveRequest;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsHris;
use Tests\TestCase;

class PasswordResetAndNotificationsTest extends TestCase
{
    use BuildsHris, RefreshDatabase;

    public function test_alur_reset_kata_sandi_berhasil_dan_token_hangus(): void
    {
        Notification::fake();

        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee, ['email' => 'karyawan@cakrahr.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('success');

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use (&$token) {
            $token = $notification->token;

            return true;
        });
        $this->assertNotEmpty($token);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Auth::attempt(['email' => $user->email, 'password' => 'password-baru-123']));
        Auth::logout();

        // Token yang sama tidak bisa dipakai dua kali.
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-lain-456',
            'password_confirmation' => 'password-lain-456',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }

    public function test_email_tidak_terdaftar_tetap_mendapat_pesan_sukses(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'tidakada@cakrahr.test'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_pengajuan_cuti_memberi_tahu_approver(): void
    {
        Mail::fake();

        $employee = $this->buildEmployee();
        $requester = $this->buildUser('employee', $employee, ['email' => 'pengaju@cakrahr.test']);
        $this->buildUser('hr', $this->buildEmployee(), ['email' => 'hr@cakrahr.test']);
        $type = $this->buildLeaveType();

        $this->actingAs($requester)
            ->post(route('leave.store'), [
                'leave_type_id' => $type->id,
                'start_date' => '2026-09-07',
                'end_date' => '2026-09-08',
                'reason' => 'Acara keluarga',
            ])
            ->assertRedirect();

        Mail::assertSent(GenericNotificationMail::class, fn ($mail) => $mail->hasTo('hr@cakrahr.test'));
    }

    public function test_approval_cuti_mengirim_email_ke_karyawan(): void
    {
        Mail::fake();

        $employee = $this->buildEmployee();
        $user = $this->buildUser('employee', $employee, ['email' => 'cuti@cakrahr.test']);
        $approver = $this->buildUser('hr', $this->buildEmployee());
        $type = $this->buildLeaveType();

        $leave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'start_date' => '2026-09-07',
            'end_date' => '2026-09-08',
            'days' => 2,
            'reason' => 'Acara keluarga',
            'status' => 'pending',
        ]);

        $this->actingAs($approver)
            ->post(route('leave.approve', $leave))
            ->assertRedirect();

        Mail::assertSent(GenericNotificationMail::class, fn ($mail) => $mail->hasTo($user->email));
    }
}
