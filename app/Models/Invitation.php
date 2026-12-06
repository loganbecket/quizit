<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $email
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['email', 'token_hash', 'expires_at'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    /**
     * How many days an invitation link works.
     */
    public const DAYS_VALID = 7;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    /**
     * Create an invitation for an email address and return it with its secret token.
     * Only a hash of the token is stored, so the token exists only in the email link.
     * Any earlier unused invitation for the same address stops working.
     *
     * @return array{0: Invitation, 1: string}
     */
    public static function createFor(string $email): array
    {
        $email = Str::lower(trim($email));
        $token = Str::random(64);

        static::query()->where('email', $email)->whereNull('accepted_at')->delete();

        $invitation = static::create([
            'email' => $email,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(self::DAYS_VALID),
        ]);

        return [$invitation, $token];
    }

    /**
     * Find the unused, unexpired invitation that matches a token.
     */
    public static function findValid(?string $token): ?Invitation
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        return static::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    /**
     * Limit a query to invitations that can still be used.
     *
     * @param  Builder<Invitation>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }
}
