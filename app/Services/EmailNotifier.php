<?php

namespace App\Services;

use App\Mail\GenericNotificationMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Pengirim email notifikasi operasional (approval cuti, dinas luar, dll).
 *
 * Kegagalan pengiriman tidak boleh menggagalkan transaksi bisnis yang
 * memicu email, jadi semua pengiriman dibungkus try/catch dan dicatat.
 */
class EmailNotifier
{
    /**
     * Beri tahu semua approver: admin & HR (semua cabang) + manager cabang terkait.
     *
     * @param  array<int, string>  $lines
     */
    public function notifyApprovers(?int $branchId, string $subject, string $heading, array $lines, ?string $actionUrl = null): void
    {
        $recipients = User::query()
            ->where('active', true)
            ->where(function ($query) use ($branchId) {
                $query->whereIn('role', ['admin', 'hr']);

                if ($branchId) {
                    $query->orWhere(function ($inner) use ($branchId) {
                        $inner->where('role', 'manager')
                            ->whereHas('employee', fn ($employee) => $employee->where('branch_id', $branchId));
                    });
                }
            })
            ->get();

        $this->sendToUsers($recipients, $subject, $heading, $lines, $actionUrl);
    }

    public function notifyUser(?User $user, string $subject, string $heading, array $lines, ?string $actionUrl = null): void
    {
        if (! $user || ! $user->active) {
            return;
        }

        $this->sendToUsers(collect([$user]), $subject, $heading, $lines, $actionUrl);
    }

    private function sendToUsers(iterable $users, string $subject, string $heading, array $lines, ?string $actionUrl): void
    {
        foreach ($users as $user) {
            try {
                Mail::to($user->email)->send(new GenericNotificationMail(
                    mailSubject: $subject,
                    heading: $heading,
                    lines: $lines,
                    actionUrl: $actionUrl,
                    actionText: $actionUrl ? 'Buka CakraHR' : null,
                ));
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email notifikasi CakraHR', [
                    'to' => $user->email,
                    'subject' => $subject,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
