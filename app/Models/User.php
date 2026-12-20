<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passkeys\Contracts\PasskeyUser;
use Laravel\Passkeys\PasskeyAuthenticatable;

#[Fillable(['name', 'email'])]
#[Hidden(['remember_token', 'login_code_hash'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'login_code_expires_at' => 'datetime',
        ];
    }

    /**
     * MySQL matched email addresses case-insensitively; SQLite and PostgreSQL
     * do not. Addresses are stored lowercase, and looked up by lower(email)
     * so rows written before this, in any case, still match (CMS-166).
     *
     * @return Attribute<string, string>
     */
    protected function email(): Attribute
    {
        return Attribute::make(set: fn (string $value): string => self::normaliseEmail($value));
    }

    public static function normaliseEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public static function findByEmail(string $email): ?self
    {
        return static::whereRaw('lower(email) = ?', [self::normaliseEmail($email)])->orderBy('id')->first();
    }

    /**
     * The app is passwordless and has no password column, but Laravel refuses
     * a remember-me cookie unless this returns a string.
     */
    public function getAuthPassword(): string
    {
        return '';
    }
}
