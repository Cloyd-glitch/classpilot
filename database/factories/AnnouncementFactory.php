<?php

namespace Database\Factories;

use App\Enums\AnnouncementAudience;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'author_user_id' => fn (array $attributes): int => User::factory()->create([
                'school_id' => $attributes['school_id'],
                'role' => UserRole::SchoolAdmin,
            ])->id,
            'section_id' => null,
            'school_class_id' => null,
            'title' => fake()->sentence(5),
            'body' => fake()->paragraph(2),
            'audience' => AnnouncementAudience::AllSchool,
            'is_pinned' => false,
            'published_at' => now()->subMinute(),
            'email_dispatched_at' => null,
            'email_recipients_count' => 0,
        ];
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $schoolClass->school_id,
            'author_user_id' => $schoolClass->teacher_id,
            'school_class_id' => $schoolClass->id,
            'section_id' => $schoolClass->section_id,
            'audience' => AnnouncementAudience::SchoolClass,
        ]);
    }

    public function forSection(Section $section): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $section->school_id,
            'section_id' => $section->id,
            'audience' => AnnouncementAudience::Section,
        ]);
    }

    public function pinned(): static
    {
        return $this->state(fn (): array => [
            'is_pinned' => true,
        ]);
    }

    public function staffOnly(): static
    {
        return $this->state(fn (): array => [
            'audience' => AnnouncementAudience::StaffOnly,
        ]);
    }

    public function studentsAndParents(): static
    {
        return $this->state(fn (): array => [
            'audience' => AnnouncementAudience::StudentsAndParents,
        ]);
    }
}
