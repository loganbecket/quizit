<?php

namespace App\Models;

use App\Support\Avatars;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property string|null $theme
 * @property string|null $background_design
 * @property array<string, string|list<string>> $avatar
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'theme', 'background_design', 'avatar'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The user's avatar choices. A user who has not made an avatar gets one picked for them.
     *
     * @return Attribute<array<string, string|list<string>>, array<string, mixed>>
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): array => Avatars::complete(
                (int) $this->id,
                $value === null ? null : json_decode($value, true),
            ),
            set: fn (array $value): string => json_encode($value, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * Get the user's study sets.
     *
     * @return HasMany<StudySet, $this>
     */
    public function studySets(): HasMany
    {
        return $this->hasMany(StudySet::class);
    }

    /**
     * Get the user's courses.
     *
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
