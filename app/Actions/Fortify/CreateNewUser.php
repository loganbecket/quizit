<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Create an account for a person who opened a valid invitation link.
     * The account uses the invited email address, which the link proves that
     * the person controls, so the account starts out verified.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $this->ensureIsNotRateLimited();

        $invitation = Invitation::findValid($input['invitation'] ?? null);

        if ($invitation === null) {
            throw ValidationException::withMessages([
                'email' => __('This invitation link is invalid, expired, or already used.'),
            ]);
        }

        $input['email'] = $invitation->email;

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return DB::transaction(function () use ($input, $invitation): User {
            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $invitation->forceFill(['accepted_at' => now()])->save();

            return $user;
        });
    }

    /**
     * Allow at most five registration attempts per hour from one IP address.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        $key = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Too many registration attempts. Please try again in :minutes minutes.', [
                    'minutes' => (int) ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        RateLimiter::hit($key, 3600);
    }
}
