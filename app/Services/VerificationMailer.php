<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

final class VerificationMailer
{
    public function configured(): bool
    {
        $mailer = config('mail.default');
        if (app()->environment('testing') && $mailer === 'array') return true;
        if ($mailer !== 'smtp') return false;
        $host = config('mail.mailers.smtp.host');
        $from = config('mail.from.address');
        if (! $host || !filter_var($from, FILTER_VALIDATE_EMAIL) || str_ends_with($from, '@example.com')) return false;
        if (app()->environment('production') && (!config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password') || in_array($host,['localhost','127.0.0.1']))) return false;

        return true;
    }

    public function send(User $user): string
    {
        if ($user->hasVerifiedEmail()) return 'verified';
        if (!$this->configured()) return 'not-configured';
        $key = 'verification-email:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, 1)) return 'throttled';
        RateLimiter::hit($key, 60);
        try {
            $user->sendEmailVerificationNotification();
            return 'sent';
        } catch (\Throwable $exception) {
            // Never log email content, signed URLs, SMTP credentials or provider responses.
            Log::warning('Verification email delivery failed', ['exception_type'=>get_class($exception)]);
            return 'failed';
        }
    }
}
