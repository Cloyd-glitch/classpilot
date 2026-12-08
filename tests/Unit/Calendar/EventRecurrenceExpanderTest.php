<?php

use App\Enums\RecurrenceFrequency;
use App\Models\SchoolEvent;
use App\Services\Calendar\EventRecurrenceExpander;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

it('expands a single non-recurring event only when it intersects the range', function (): void {
    $expander = new EventRecurrenceExpander;

    $event = new SchoolEvent([
        'title' => 'Science Fair',
        'starts_at' => '2026-10-15 09:00:00',
        'ends_at' => '2026-10-15 11:30:00',
        'recurrence_frequency' => RecurrenceFrequency::None,
        'recurrence_interval' => 1,
    ]);

    $inside = $expander->expand(
        $event,
        CarbonImmutable::parse('2026-10-01 00:00:00', 'UTC'),
        CarbonImmutable::parse('2026-10-31 23:59:59', 'UTC'),
    );

    expect($inside)->toHaveCount(1)
        ->and($inside[0]['occurrence_date'])->toBe('2026-10-15')
        ->and($inside[0]['ends_at']->format('H:i'))->toBe('11:30');

    $outside = $expander->expand(
        $event,
        CarbonImmutable::parse('2026-11-01 00:00:00', 'UTC'),
        CarbonImmutable::parse('2026-11-30 23:59:59', 'UTC'),
    );

    expect($outside)->toBeEmpty();
});

it('expands weekly recurring events across boundaries respecting interval and until date', function (): void {
    $expander = new EventRecurrenceExpander;

    $event = new SchoolEvent([
        'title' => 'Biweekly Robotics Club',
        'starts_at' => '2026-10-05 15:00:00',
        'ends_at' => '2026-10-05 16:00:00',
        'recurrence_frequency' => RecurrenceFrequency::Weekly,
        'recurrence_interval' => 2,
        'recurrence_until' => '2026-11-10',
    ]);

    $occurrences = $expander->expand(
        $event,
        CarbonImmutable::parse('2026-10-01 00:00:00', 'UTC'),
        CarbonImmutable::parse('2026-11-30 23:59:59', 'UTC'),
    );

    expect($occurrences->pluck('occurrence_date')->all())->toBe([
        '2026-10-05',
        '2026-10-19',
        '2026-11-02',
    ]);
});

it('expands daily recurring events honoring recurrence_count', function (): void {
    $expander = new EventRecurrenceExpander;

    $event = new SchoolEvent([
        'title' => 'Midterm Review',
        'starts_at' => '2026-10-10 08:00:00',
        'ends_at' => '2026-10-10 09:00:00',
        'recurrence_frequency' => RecurrenceFrequency::Daily,
        'recurrence_interval' => 1,
        'recurrence_count' => 3,
    ]);

    $occurrences = $expander->expand(
        $event,
        CarbonImmutable::parse('2026-10-01 00:00:00', 'UTC'),
        CarbonImmutable::parse('2026-10-31 23:59:59', 'UTC'),
    );

    expect($occurrences->pluck('occurrence_date')->all())->toBe([
        '2026-10-10',
        '2026-10-11',
        '2026-10-12',
    ]);
});

it('clamps monthly recurrence cleanly on 31st without losing the anchor day in later months', function (): void {
    $expander = new EventRecurrenceExpander;

    $event = new SchoolEvent([
        'title' => 'Monthly Board Review',
        'starts_at' => '2026-01-31 10:00:00',
        'ends_at' => '2026-01-31 11:00:00',
        'recurrence_frequency' => RecurrenceFrequency::Monthly,
        'recurrence_interval' => 1,
        'recurrence_count' => 4,
    ]);

    $occurrences = $expander->expand(
        $event,
        CarbonImmutable::parse('2026-01-01 00:00:00', 'UTC'),
        CarbonImmutable::parse('2026-05-01 00:00:00', 'UTC'),
    );

    expect($occurrences->pluck('occurrence_date')->all())->toBe([
        '2026-01-31',
        '2026-02-28',
        '2026-03-31',
        '2026-04-30',
    ]);
});

it('merges and sorts multiple events chronologically in the requested school timezone', function (): void {
    $expander = new EventRecurrenceExpander;

    // 2026-10-12 01:00 UTC is 2026-10-12 09:00 in Asia/Manila
    $earlyMorning = new SchoolEvent([
        'title' => 'Flag Ceremony',
        'starts_at' => '2026-10-12 01:00:00',
        'ends_at' => '2026-10-12 01:30:00',
        'recurrence_frequency' => RecurrenceFrequency::None,
        'recurrence_interval' => 1,
    ]);

    // 2026-10-12 06:00 UTC is 2026-10-12 14:00 in Asia/Manila
    $afternoon = new SchoolEvent([
        'title' => 'Faculty Sync',
        'starts_at' => '2026-10-12 06:00:00',
        'ends_at' => '2026-10-12 07:00:00',
        'recurrence_frequency' => RecurrenceFrequency::None,
        'recurrence_interval' => 1,
    ]);

    $occurrences = $expander->expandMany(
        [$afternoon, $earlyMorning],
        CarbonImmutable::parse('2026-10-12 00:00:00', 'Asia/Manila'),
        CarbonImmutable::parse('2026-10-12 23:59:59', 'Asia/Manila'),
        'Asia/Manila',
    );

    expect($occurrences)->toHaveCount(2)
        ->and($occurrences[0]['event']->title)->toBe('Flag Ceremony')
        ->and($occurrences[0]['starts_at']->format('H:i'))->toBe('09:00')
        ->and($occurrences[1]['event']->title)->toBe('Faculty Sync')
        ->and($occurrences[1]['starts_at']->format('H:i'))->toBe('14:00');
});
