<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Config;

/**
 * Indonesian, UNMARIS-branded email verification notification.
 *
 * Keeps Laravel's signed verification URL (expiring, single-use). It is sent
 * synchronously on purpose: the app does not run a queue worker, so queueing
 * would silently stop verification emails from going out. Callers wrap the
 * send in try/catch so an SMTP failure never breaks registration or profile
 * updates.
 */
class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return (new MailMessage)
            ->subject('Verifikasi Email Akun PMB UNMARIS')
            ->view('mail.verify-email', [
                'url' => $url,
                'userName' => $notifiable->name,
                'expiresInMinutes' => (int) Config::get('auth.verification.expire', 60),
            ]);
    }
}
