<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class VerifyLoginCode
{
    private const MAX_FAILURES = 5;

    public const MAX_FAILURES_PER_DAY = 50;

    public function handle(User $user, string $code): bool
    {
        if (! $user->login_code_hash || ! $user->login_code_expires_at) {
            return false;
        }

        if (RateLimiter::tooManyAttempts($this->dailyKey($user), self::MAX_FAILURES_PER_DAY)) {
            return false;
        }

        if ($user->login_code_expires_at->isPast()) {
            return false;
        }

        if (! Hash::check($code, $user->login_code_hash)) {
            $this->recordFailure($user);

            return false;
        }

        $this->clear($user);

        return true;
    }

    private function dailyKey(User $user): string
    {
        return 'login-code-failures-daily:'.$user->id;
    }

    private function recordFailure(User $user): void
    {
        RateLimiter::hit($this->dailyKey($user), 86400);

        // Increment and read back in the database: parallel guesses each load
        // the same stale count, so counting in memory would never reach the cap.
        User::whereKey($user->getKey())->increment('login_code_attempts');

        if (User::whereKey($user->getKey())->value('login_code_attempts') >= self::MAX_FAILURES) {
            $this->clear($user);
        }
    }

    private function clear(User $user): void
    {
        $user->forceFill([
            'login_code_hash' => null,
            'login_code_expires_at' => null,
            'login_code_attempts' => 0,
        ])->save();
    }
}
