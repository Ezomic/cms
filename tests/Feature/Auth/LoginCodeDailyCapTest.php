<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\SendLoginCode;
use App\Actions\Auth\VerifyLoginCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginCodeDailyCapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    private function issue(User $user): bool
    {
        $before = $user->fresh()?->login_code_hash;

        app(SendLoginCode::class)->handle($user);
        $this->travel(61)->seconds();

        return $user->fresh()?->login_code_hash !== $before;
    }

    private function knownCode(User $user): void
    {
        $user->forceFill(['login_code_hash' => Hash::make('123456'), 'login_code_expires_at' => now()->addMinutes(10)])->save();
    }

    public function test_no_more_than_twenty_codes_are_issued_per_account_per_day(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < SendLoginCode::MAX_CODES_PER_DAY; $i++) {
            $this->assertTrue($this->issue($user));
        }

        $this->assertFalse($this->issue($user));

        $this->travel(1)->day();

        $this->assertTrue($this->issue($user));
    }

    public function test_after_fifty_failures_in_a_day_even_the_right_code_is_refused(): void
    {
        $user = User::factory()->create();
        $verify = app(VerifyLoginCode::class);

        for ($i = 0; $i < VerifyLoginCode::MAX_FAILURES_PER_DAY; $i++) {
            $this->knownCode($user);
            $this->assertFalse($verify->handle($user->fresh() ?? $user, '000000'));
        }

        $this->knownCode($user);
        $this->assertFalse($verify->handle($user->fresh() ?? $user, '123456'));

        $this->travel(1)->day();
        $this->knownCode($user);

        $this->assertTrue($verify->handle($user->fresh() ?? $user, '123456'));
    }
}
