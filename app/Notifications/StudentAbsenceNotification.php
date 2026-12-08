<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StudentAbsenceNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $studentName,
        public readonly string $subjectName,
        public readonly string $recordedDate,
        public readonly string $teacherName,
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
            ->subject("[{$this->schoolName}] Absence notice for {$this->studentName}")
            ->greeting('Hello,')
            ->line("{$this->studentName} was marked absent for {$this->subjectName} on {$this->recordedDate} (Instructor: {$this->teacherName}).")
            ->line('If this absence is excused or you have questions, please contact the school office.');
    }
}
