<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class PlayerVerifyEmail extends VerifyEmail
{
    protected function buildMailMessage($url)
    {
        return (new MailMessage)
            ->subject(__('Verifikasi email PS Seleraku'))
            ->greeting(__('Halo, pemain!'))
            ->line(__('Konfirmasikan alamat emailmu untuk mengaktifkan akun PS Seleraku.'))
            ->action(__('Verifikasi email saya'), $url)
            ->line(__('Tautan berlaku selama 60 menit. Jika kedaluwarsa, masuk ke akunmu dan kirim ulang.'))
            ->line(__('Jika kamu tidak membuat akun ini, abaikan email ini.'));
    }
}
