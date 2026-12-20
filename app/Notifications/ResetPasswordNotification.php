<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);

        return (new MailMessage)
            ->subject('Atur ulang kata sandi CakraHR')
            ->greeting('Halo '.$notifiable->name.',')
            ->line('Anda menerima email ini karena ada permintaan atur ulang kata sandi untuk akun CakraHR Anda.')
            ->action('Atur ulang kata sandi', $url)
            ->line('Tautan ini hanya berlaku selama 60 menit dan hanya bisa dipakai satu kali.')
            ->line('Jika Anda tidak meminta perubahan ini, abaikan email ini — kata sandi Anda tetap sama.');
    }
}
