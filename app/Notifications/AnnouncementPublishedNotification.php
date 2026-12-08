<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AnnouncementPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $title,
        public readonly string $body,
        public readonly string $authorName,
        public readonly string $audienceLabel,
        public readonly string $viewUrl,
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
            ->subject("[{$this->schoolName}] {$this->title}")
            ->greeting('School Announcement')
            ->line("Posted by {$this->authorName} · Audience: {$this->audienceLabel}");

        foreach (preg_split('/\R+/', trim($this->body)) ?: [] as $paragraph) {
            if ($paragraph !== '') {
                $message->line($paragraph);
            }
        }

        return $message
            ->action('View Announcements', $this->viewUrl)
            ->line("You received this notice from {$this->schoolName} on ClassPilot.");
    }
}
