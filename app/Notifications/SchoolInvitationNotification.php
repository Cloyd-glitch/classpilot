<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SchoolInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $inviterName,
        public readonly string $roleLabel,
        public readonly string $acceptUrl,
        public readonly CarbonInterface $expiresAt,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("You're invited to join {$this->schoolName} on ClassPilot")
            ->greeting('Hello,')
            ->line("{$this->inviterName} invited you to join {$this->schoolName} as a {$this->roleLabel}.")
            ->action('Accept Invitation', $this->acceptUrl)
            ->line('This invitation expires on '.$this->expiresAt->toFormattedDateString().'.')
            ->line('If you were not expecting this invitation, you can safely ignore this email.');
    }
}
