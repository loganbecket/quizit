<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class FeatureRequestNotification extends Notification
{
    public function __construct(
        private User $user,
        private string $request,
        private ?string $page,
    ) {}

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
     * Get the mail representation of the notification. A reply goes to the user who sent it.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__(':app request from :name', ['app' => config('app.name'), 'name' => $this->user->name]))
            ->replyTo($this->user->email, $this->user->name)
            ->greeting(__('New request'))
            ->line(__(':name (:email) sent this request:', ['name' => $this->user->name, 'email' => $this->user->email]));

        foreach (preg_split('/\R{2,}/', trim($this->request)) ?: [] as $paragraph) {
            $message->line($paragraph);
        }

        if ($this->page !== null) {
            $message->line(__('They were on this page: :page', ['page' => $this->page]));
        }

        return $message->salutation(__('Reply to this email to answer them.'));
    }
}
