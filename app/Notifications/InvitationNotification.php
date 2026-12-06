<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification
{
    public function __construct(private string $url) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $app = config('app.name');

        return (new MailMessage)
            ->subject(__('You are invited to :app', ['app' => $app]))
            ->line(__('You have been invited to create an account on :app, a study app for flashcards and practice tests.', ['app' => $app]))
            ->action(__('Create your account'), $this->url)
            ->line(__('This invitation link works for :days days and can be used once.', ['days' => Invitation::DAYS_VALID]));
    }
}
