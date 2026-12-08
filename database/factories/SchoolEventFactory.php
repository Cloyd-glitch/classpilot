<?php

namespace Database\Factories;

use App\Enums\EventCategory;
use App\Enums\RecurrenceFrequency;
use App\Enums\UserRole;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolEvent>
 */
class SchoolEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = now()->addDays(2)->setTime(9, 0);

        return [
            'school_id' => School::factory(),
            'created_by_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::SchoolAdmin,
            ])->id,
            'school_year_id' => null,
            'section_id' => null,
            'school_class_id' => null,
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(10),
            'location' => 'Main Hall',
            'category' => EventCategory::SchoolEvent,
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHour(),
            'is_all_day' => false,
            'recurrence_frequency' => RecurrenceFrequency::None,
            'recurrence_interval' => 1,
            'recurrence_until' => null,
            'recurrence_count' => null,
            'send_reminder_email' => false,
            'reminder_minutes_before' => null,
        ];
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'created_by_user_id' => $schoolClass->teacher_id,
            'school_class_id' => $schoolClass->id,
            'section_id' => $schoolClass->section_id,
            'category' => EventCategory::ClassSession,
        ]);
    }

    public function forSection(Section $section): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $section->school_id,
            'section_id' => $section->id,
        ]);
    }

    public function recurring(
        RecurrenceFrequency $frequency,
        int $interval = 1,
        ?string $until = null,
        ?int $count = null,
    ): static {
        return $this->state(fn (array $attributes): array => [
            'recurrence_frequency' => $frequency,
            'recurrence_interval' => $interval,
            'recurrence_until' => $until,
            'recurrence_count' => $count,
        ]);
    }

    public function withReminder(int $minutesBefore = 60): static
    {
        return $this->state(fn (array $attributes): array => [
            'send_reminder_email' => true,
            'reminder_minutes_before' => $minutesBefore,
        ]);
    }
}
