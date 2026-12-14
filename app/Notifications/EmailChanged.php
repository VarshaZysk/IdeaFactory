<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailChanged extends Notification
{
    use Queueable;

    public function __construct(
        public User $user,
        public string $originalEmail,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your email address was changed')
            ->greeting("Hello {$this->user->name},")
            ->line("The email address on your account was changed from {$this->originalEmail} to {$this->user->email}.")
            ->line('If you made this change, you can ignore this message.')
            ->line('If you did not, please contact us right away.');
    }
}
