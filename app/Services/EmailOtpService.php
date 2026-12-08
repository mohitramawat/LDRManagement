<?php

namespace App\Services;

use App\Mail\LoginOtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailOtpService
{
    public function isEnabled(): bool
    {
        return (bool) config('otp.enabled', false);
    }

    /**
     * Generate, store (hashed), and email a fresh single-use OTP to the user.
     */
    public function sendForUser(User $user): EmailOtp
    {
        $length = max(4, min(8, (int) config('otp.length', 6)));
        $expiryMinutes = max(1, (int) config('otp.expiry_minutes', 5));

        $max = (10 ** $length) - 1;
        $code = str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);

        $otp = DB::transaction(function () use ($user, $code, $expiryMinutes): EmailOtp {
            EmailOtp::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            return EmailOtp::create([
                'user_id' => $user->id,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($expiryMinutes),
                'last_sent_at' => now(),
            ]);
        });

        Mail::to($user->email)->send(new LoginOtpMail($user, $code, $expiryMinutes));

        return $otp;
    }

    public function secondsUntilResend(User $user): int
    {
        $cooldown = max(0, (int) config('otp.resend_cooldown_seconds', 60));
        if ($cooldown === 0) {
            return 0;
        }

        $latest = EmailOtp::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        if (! $latest || ! $latest->last_sent_at) {
            return 0;
        }

        $availableAt = $latest->last_sent_at->copy()->addSeconds($cooldown);

        return $availableAt->isFuture() ? (int) now()->diffInSeconds($availableAt, false) : 0;
    }

    /**
     * Verify a submitted OTP code against the latest active OTP for the user.
     *
     * @return array{ok: bool, reason?: string, remaining?: int}
     */
    public function verify(User $user, string $code): array
    {
        $maxAttempts = max(1, (int) config('otp.max_attempts', 5));

        $otp = EmailOtp::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp || $otp->isExpired()) {
            return ['ok' => false, 'reason' => 'expired'];
        }

        if ($otp->attempts >= $maxAttempts) {
            $otp->update(['used_at' => now()]);

            return ['ok' => false, 'reason' => 'max_attempts', 'remaining' => 0];
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $attempts = $otp->attempts + 1;
            $updates = ['attempts' => $attempts];
            if ($attempts >= $maxAttempts) {
                $updates['used_at'] = now();
            }
            $otp->update($updates);

            return [
                'ok' => false,
                'reason' => $attempts >= $maxAttempts ? 'max_attempts' : 'invalid',
                'remaining' => max(0, $maxAttempts - $attempts),
            ];
        }

        $otp->update(['used_at' => now()]);

        return ['ok' => true];
    }
}
