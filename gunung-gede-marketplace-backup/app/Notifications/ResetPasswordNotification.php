<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $otp, public string $email)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Atur Ulang Kata Sandi - Gede Booking')
            ->greeting('Halo ' . $notifiable->name . '!')
            ->line('Anda menerima email ini karena kami menerima permintaan atur ulang kata sandi untuk akun Anda.')
            ->line('Gunakan kode OTP berikut untuk mengatur ulang kata sandi Anda:')
            ->line('**' . $this->otp . '**')
            ->line('Kode ini berlaku selama 60 menit.')
            ->line('Jika Anda tidak meminta atur ulang kata sandi, abaikan email ini.');
    }
}