<?php

namespace App\Services\Calendar;

use App\Enums\RecurrenceFrequency;
use App\Models\SchoolEvent;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class EventRecurrenceExpander
{
    private const MAX_OCCURRENCES = 730;

    /**
     * Expand all events into concrete occurrences intersecting the given date/time window.
     *
     * @param  iterable<int, SchoolEvent>  $events
     * @return Collection<int, array{event: SchoolEvent, occurrence_date: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable}>
     */
    public function expandMany(
        iterable $events,
        CarbonInterface $rangeStart,
        CarbonInterface $rangeEnd,
        string $timezone = 'UTC',
    ): Collection {
        $occurrences = collect();

        foreach ($events as $event) {
            $occurrences = $occurrences->concat(
                $this->expand($event, $rangeStart, $rangeEnd, $timezone),
            );
        }

        return $occurrences
            ->sortBy(static fn (array $item): int => $item['starts_at']->getTimestamp())
            ->values();
    }

    /**
     * Expand a single event (non-recurring or recurring) over the visible window.
     *
     * @return Collection<int, array{event: SchoolEvent, occurrence_date: string, starts_at: CarbonImmutable, ends_at: CarbonImmutable}>
     */
    public function expand(
        SchoolEvent $event,
        CarbonInterface $rangeStart,
        CarbonInterface $rangeEnd,
        string $timezone = 'UTC',
    ): Collection {
        $windowStart = CarbonImmutable::instance($rangeStart)->setTimezone($timezone);
        $windowEnd = CarbonImmutable::instance($rangeEnd)->setTimezone($timezone);

        if ($windowEnd->lessThan($windowStart)) {
            return collect();
        }

        $baseStart = CarbonImmutable::instance($event->starts_at)->setTimezone($timezone);
        $baseEnd = CarbonImmutable::instance($event->ends_at)->setTimezone($timezone);
        $durationSeconds = max(0, (int) $baseStart->diffInSeconds($baseEnd));

        $frequency = $event->recurrence_frequency ?? RecurrenceFrequency::None;

        if ($frequency === RecurrenceFrequency::None) {
            if ($baseEnd->lessThan($windowStart) || $baseStart->greaterThan($windowEnd)) {
                return collect();
            }

            return collect([[
                'event' => $event,
                'occurrence_date' => $baseStart->toDateString(),
                'starts_at' => $baseStart,
                'ends_at' => $baseEnd,
            ]]);
        }

        $interval = max(1, (int) $event->recurrence_interval);
        $untilEnd = $event->recurrence_until !== null
            ? CarbonImmutable::parse($event->recurrence_until->toDateString(), $timezone)->endOfDay()
            : null;
        $maxCount = $event->recurrence_count !== null
            ? min(self::MAX_OCCURRENCES, max(1, (int) $event->recurrence_count))
            : self::MAX_OCCURRENCES;

        $results = collect();

        for ($index = 0; $index < $maxCount; $index++) {
            $occurrenceStart = $this->advanceDate($baseStart, $frequency, $index * $interval);

            if ($untilEnd !== null && $occurrenceStart->greaterThan($untilEnd)) {
                break;
            }

            if ($occurrenceStart->greaterThan($windowEnd)) {
                break;
            }

            $occurrenceEnd = $occurrenceStart->addSeconds($durationSeconds);

            if ($occurrenceEnd->greaterThanOrEqualTo($windowStart) && $occurrenceStart->lessThanOrEqualTo($windowEnd)) {
                $results->push([
                    'event' => $event,
                    'occurrence_date' => $occurrenceStart->toDateString(),
                    'starts_at' => $occurrenceStart,
                    'ends_at' => $occurrenceEnd,
                ]);
            }
        }

        return $results;
    }

    private function advanceDate(CarbonImmutable $baseStart, RecurrenceFrequency $frequency, int $steps): CarbonImmutable
    {
        if ($steps === 0) {
            return $baseStart;
        }

        return match ($frequency) {
            RecurrenceFrequency::Daily => $baseStart->addDays($steps),
            RecurrenceFrequency::Weekly => $baseStart->addWeeks($steps),
            RecurrenceFrequency::Monthly => $baseStart->addMonthsNoOverflow($steps),
            default => $baseStart,
        };
    }
}
