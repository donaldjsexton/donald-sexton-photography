<?php

namespace App\Services\Auth;

use App\Mail\OneTimeCodeMail;
use App\Models\LoginCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Emailed 6-digit one-time codes, used as light identity verification
 * (contract signing) and as a passwordless portal login.
 */
class OneTimeCodeService
{
    public const TTL_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const MAX_SENDS_PER_HOUR = 3;

    /** Returns false when the send limit is hit (nothing is sent). */
    public function issue(string $email, string $purpose, string $context = 'continue'): bool
    {
        $email = mb_strtolower(trim($email));

        $recent = LoginCode::where('email', $email)->where('purpose', $purpose)
            ->where('created_at', '>=', now()->subHour())->count();

        if ($recent >= self::MAX_SENDS_PER_HOUR) {
            return false;
        }

        // Only the newest code is ever valid.
        LoginCode::where('email', $email)->where('purpose', $purpose)->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        LoginCode::create([
            'email' => $email,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        Mail::to($email)->send(new OneTimeCodeMail($code, $context, self::TTL_MINUTES));

        return true;
    }

    public function verify(string $email, string $purpose, string $code): bool
    {
        $email = mb_strtolower(trim($email));
        $code = preg_replace('/\D/', '', $code) ?? '';

        $row = LoginCode::where('email', $email)->where('purpose', $purpose)
            ->whereNull('used_at')->where('expires_at', '>', now())
            ->latest('id')->first();

        if (! $row || $row->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }

        $row->increment('attempts');

        if (strlen($code) !== 6 || ! Hash::check($code, $row->code_hash)) {
            return false;
        }

        $row->forceFill(['used_at' => now()])->save();

        return true;
    }

    public static function mask(string $email): string
    {
        [$user, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($user, 0, 1).str_repeat('*', max(mb_strlen($user) - 1, 2)).'@'.$domain;
    }
}
