<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Messages\Actions\SendMessage;
use App\Modules\Messages\Data\LinkMessage;
use App\Modules\Messages\Data\MessageKind;
use App\Support\Language;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\TwoFactorAuthenticatable;
use SensitiveParameter;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Language $language
 * @property Carbon|null $email_verified_at
 * @property string|null $phone
 * @property string|null $password null until an invited person sets the first one
 * @property int|null $home_location_id only a member has one
 * @property CarbonImmutable|null $invited_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'phone', 'home_location_id', 'language', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
final class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * @param  string  $token
     */
    #[\Override]
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        resolve(SendMessage::class)->handle($this->id, new LinkMessage(
            MessageKind::NewPassword,
            route('password.reset', ['token' => $token, 'email' => $this->email]),
            $this->email,
            config()->integer('auth.passwords.users.expire'),
        ));
    }

    /**
     * Confirms only the address that the link was for. The user can change it at the same time.
     */
    #[\Override]
    public function markEmailAsVerified(): bool
    {
        $isConfirmed = self::query()->whereKey($this->id)->where('email', $this->email)
            ->update(['email_verified_at' => now()]) === 1;
        $this->refresh();

        return $isConfirmed;
    }

    #[\Override]
    public function sendEmailVerificationNotification(): void
    {
        $minutes = 60;
        $link = URL::temporarySignedRoute('verification.verify', now()->addMinutes($minutes), [
            'id' => $this->id,
            'hash' => sha1($this->email),
        ]);

        resolve(SendMessage::class)->handle($this->id, new LinkMessage(MessageKind::EmailCheck, $link, $this->email, $minutes));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'invited_at' => 'datetime',
            'language' => Language::class,
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
