<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $this->ensureIsNotRateLimited();
        $this->rejectBots($input);

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            ...(Turnstile::enabled() ? ['cf-turnstile-response' => ['required', new Turnstile(request()->ip())]] : []),
        ], [
            'cf-turnstile-response.required' => __('Please complete the bot check.'),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    /**
     * Reject the sign-up when the hidden "website" field is filled in.
     * People never see that field, but many bots fill in every field.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    private function rejectBots(array $input): void
    {
        if (filled($input['website'] ?? null)) {
            throw ValidationException::withMessages([
                'email' => __('We could not create your account. Please try again.'),
            ]);
        }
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
