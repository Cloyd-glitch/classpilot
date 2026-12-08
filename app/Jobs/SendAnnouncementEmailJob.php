<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\School;
use App\Notifications\AnnouncementPublishedNotification;
use App\Services\Communication\AudienceRecipientResolver;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendAnnouncementEmailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $announcementId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext, AudienceRecipientResolver $recipientResolver): void
    {
        $school = School::query()->find($this->schoolId);

        if ($school === null || ! $school->is_active) {
            return;
        }

        $tenantContext->runForSchool($school, function () use ($school, $recipientResolver): void {
            $announcement = Announcement::query()
                ->with(['author', 'section', 'schoolClass.subject'])
                ->find($this->announcementId);

            if (
                $announcement === null
                || $announcement->published_at === null
                || $announcement->published_at->isFuture()
                || $announcement->email_dispatched_at !== null
            ) {
                return;
            }

            $emails = $recipientResolver->forAnnouncement($announcement);
            $viewUrl = route('announcements.index');

            foreach ($emails as $email) {
                Notification::route('mail', $email)->notify(
                    new AnnouncementPublishedNotification(
                        schoolName: $school->name,
                        title: $announcement->title,
                        body: $announcement->body,
                        authorName: $announcement->author?->name ?? 'School Office',
                        audienceLabel: $announcement->audienceSummary(),
                        viewUrl: $viewUrl,
                    ),
                );
            }

            $announcement->forceFill([
                'email_dispatched_at' => now(),
                'email_recipients_count' => count($emails),
            ])->saveQuietly();
        });
    }
}
