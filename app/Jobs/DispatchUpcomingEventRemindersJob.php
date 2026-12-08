<?php

namespace App\Jobs;

use App\Models\EventReminderDispatch;
use App\Models\School;
use App\Models\SchoolEvent;
use App\Notifications\EventReminderNotification;
use App\Services\Calendar\EventRecurrenceExpander;
use App\Services\Communication\AudienceRecipientResolver;
use App\Services\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class DispatchUpcomingEventRemindersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly ?int $schoolId = null,
        public readonly ?string $referenceIso8601 = null,
    ) {}

    public function handle(
        TenantContext $tenantContext,
        EventRecurrenceExpander $expander,
        AudienceRecipientResolver $recipientResolver,
    ): void {
        $referenceNow = $this->referenceIso8601 !== null
            ? CarbonImmutable::parse($this->referenceIso8601)
            : CarbonImmutable::now();

        $schools = School::query()
            ->where('is_active', true)
            ->when($this->schoolId !== null, fn ($query) => $query->where('id', $this->schoolId))
            ->get();

        foreach ($schools as $school) {
            $tenantContext->runForSchool($school, function () use ($school, $referenceNow, $expander, $recipientResolver): void {
                $this->processSchool($school, $referenceNow, $expander, $recipientResolver);
            });
        }
    }

    private function processSchool(
        School $school,
        CarbonImmutable $referenceNow,
        EventRecurrenceExpander $expander,
        AudienceRecipientResolver $recipientResolver,
    ): void {
        $timezone = $school->timezone ?: 'UTC';
        $nowInSchoolTz = $referenceNow->setTimezone($timezone);

        $events = SchoolEvent::query()
            ->with(['section', 'schoolClass.subject'])
            ->where('send_reminder_email', true)
            ->whereNotNull('reminder_minutes_before')
            ->get();

        $calendarUrl = route('calendar.index');

        foreach ($events as $event) {
            $leadMinutes = max(1, (int) $event->reminder_minutes_before);
            $windowEnd = $nowInSchoolTz->addMinutes($leadMinutes);

            $occurrences = $expander->expand($event, $nowInSchoolTz, $windowEnd, $timezone);

            foreach ($occurrences as $occurrence) {
                $occurrenceDate = $occurrence['occurrence_date'];

                $alreadyDispatched = EventReminderDispatch::query()
                    ->where('school_event_id', $event->id)
                    ->whereDate('occurrence_date', $occurrenceDate)
                    ->exists();

                if ($alreadyDispatched) {
                    continue;
                }

                $emails = $recipientResolver->forEvent($event);

                foreach ($emails as $email) {
                    Notification::route('mail', $email)->notify(
                        new EventReminderNotification(
                            schoolName: $school->name,
                            eventTitle: $event->title,
                            categoryLabel: $event->category->label(),
                            startsAtFormatted: $occurrence['starts_at']->format('M j, Y g:i A'),
                            endsAtFormatted: $occurrence['ends_at']->format('g:i A T'),
                            location: $event->location,
                            scopeLabel: $event->scopeLabel(),
                            calendarUrl: $calendarUrl,
                        ),
                    );
                }

                EventReminderDispatch::query()->create([
                    'school_id' => $school->id,
                    'school_event_id' => $event->id,
                    'occurrence_date' => $occurrenceDate,
                    'sent_at' => now(),
                    'recipients_count' => count($emails),
                ]);
            }
        }
    }
}
