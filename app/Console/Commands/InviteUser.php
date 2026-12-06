<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

#[Signature('invite {email : The email address to invite}')]
#[Description('Email an invitation link that lets one person create an account')]
class InviteUser extends Command
{
    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']])->fails()) {
            $this->error("{$email} is not a valid email address.");

            return self::FAILURE;
        }

        if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->error("{$email} already has an account.");

            return self::FAILURE;
        }

        [, $token] = Invitation::createFor($email);

        Notification::route('mail', $email)
            ->notify(new InvitationNotification(route('register', ['invitation' => $token])));

        $this->info("Sent an invitation to {$email}. The link works for ".Invitation::DAYS_VALID.' days.');

        return self::SUCCESS;
    }
}
