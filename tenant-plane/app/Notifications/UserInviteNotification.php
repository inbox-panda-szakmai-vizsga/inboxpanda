<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UserInviteNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(private string $token, private Invitation $invitation) {}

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
        $workspace = $this->invitation->workspace;
        $url = $workspace->url("/invitations/{$this->token}");
        if ($this->invitation->inviter == null) {
            return (new MailMessage)
                ->subject('Your workspace has been provisioned!')
                ->line('Press the button below to create your admin account.')
                ->action('Create Account', $url);
        }

        return (new MailMessage)
            ->subject("You have been invited to {$workspace->name}")
            ->line('Press the button below to create your account.')
            ->action('Create Account', $url)
            ->line('If you did not request this invite, you can ignore this email.');
    }
}
