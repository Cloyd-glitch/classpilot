<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $eventTitle,
        public readonly string $categoryLabel,
        public readonly string $startsAtFormatted,
        public readonly string $endsAtFormatted,
        public readonly ?string $location,
        public readonly string $scopeLabel,
        public readonly string $calendarUrl,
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
        $message = (new MailMessage)
            ->subject("[{$this->schoolName}] Upcoming {$this->categoryLabel}: {$this->eventTitle}")
            ->greeting('Upcoming School Event Reminder')
            ->line("{$this->eventTitle} ({$this->categoryLabel} · {$this->scopeLabel})")
            ->line("When: {$this->startsAtFormatted} – {$this->endsAtFormatted}");

        if ($this->location !== null && $this->location !== '') {
            $message->line("Where: {$this->location}");
        }

        return $message
            ->action('Open Calendar', $this->calendarUrl)
            ->line("Sent automatically by {$this->schoolName} via ClassPilot.");
    }
}
