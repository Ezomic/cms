<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Mail\LoginCodeMail;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class SendLoginCode
{
    private const RESEND_AFTER_SECONDS = 60;

    public const MAX_CODES_PER_DAY = 20;

    /**
     * Issuing a code at most once a minute per user. The marker lives in the
     * cache rather than being derived from the stored code, so clearing a code
     * after too many failures does not let a guesser trade it for a fresh one
     * immediately, and a request flood cannot invalidate the code the admin is
     * about to type.
     *
     * The daily cap stops a patient guesser from cycling "request, guess five
     * times" around the clock; past it, only a passkey or SSO signs in.
     */
    public function handle(User $user): void
    {
        $dailyKey = 'login-code-issued-daily:'.$user->id;

        if (RateLimiter::tooManyAttempts($dailyKey, self::MAX_CODES_PER_DAY)) {
            return;
        }

        if (! Cache::add('login-code-issued:'.$user->id, true, self::RESEND_AFTER_SECONDS)) {
            return;
        }

        RateLimiter::hit($dailyKey, 86400);

        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'login_code_hash' => Hash::make($code),
            'login_code_expires_at' => CarbonImmutable::now()->addMinutes(10),
            'login_code_attempts' => 0,
        ])->save();

        $email = $user->email;

        defer(function () use ($email, $code): void {
            try {
                Mail::to($email)->send(new LoginCodeMail($code));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
