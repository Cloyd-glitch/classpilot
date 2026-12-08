<?php

namespace Database\Seeders;

use App\Enums\AnnouncementAudience;
use App\Enums\EventCategory;
use App\Enums\RecurrenceFrequency;
use App\Models\Announcement;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\SchoolYear;
use App\Models\User;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;

class CalendarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(TenantContext::class)->withoutTenancy(function (): void {
            $school = School::query()->where('slug', 'lincoln')->first();

            if ($school === null) {
                return;
            }

            app(TenantContext::class)->runForSchool($school, function () use ($school): void {
                $admin = User::query()->where('email', 'admin@lincoln.test')->first();
                $teacher = User::query()->where('email', 'teacher@lincoln.test')->first();
                $schoolYear = SchoolYear::query()->where('is_current', true)->first();
                $mathClass = SchoolClass::query()->first();

                if ($admin === null) {
                    return;
                }

                SchoolEvent::query()->firstOrCreate(
                    ['school_id' => $school->id, 'title' => 'Weekly Morning Assembly'],
                    [
                        'created_by_user_id' => $admin->id,
                        'school_year_id' => $schoolYear?->id,
                        'location' => 'Main Courtyard',
                        'category' => EventCategory::SchoolEvent,
                        'starts_at' => now($school->timezone)->addDays(1)->setTime(8, 0)->utc(),
                        'ends_at' => now($school->timezone)->addDays(1)->setTime(8, 30)->utc(),
                        'recurrence_frequency' => RecurrenceFrequency::Weekly,
                        'recurrence_interval' => 1,
                        'recurrence_count' => 8,
                    ],
                );

                if ($teacher !== null && $mathClass !== null) {
                    SchoolEvent::query()->firstOrCreate(
                        ['school_id' => $school->id, 'title' => 'Algebra Midterm Exam'],
                        [
                            'created_by_user_id' => $teacher->id,
                            'school_year_id' => $schoolYear?->id,
                            'section_id' => $mathClass->section_id,
                            'school_class_id' => $mathClass->id,
                            'location' => $mathClass->room ?? 'Room 101',
                            'category' => EventCategory::Exam,
                            'starts_at' => now($school->timezone)->addDays(5)->setTime(9, 0)->utc(),
                            'ends_at' => now($school->timezone)->addDays(5)->setTime(10, 30)->utc(),
                            'recurrence_frequency' => RecurrenceFrequency::None,
                            'recurrence_interval' => 1,
                            'send_reminder_email' => true,
                            'reminder_minutes_before' => 1440,
                        ],
                    );
                }

                Announcement::query()->firstOrCreate(
                    ['school_id' => $school->id, 'title' => 'Welcome to the Fall Term'],
                    [
                        'author_user_id' => $admin->id,
                        'body' => 'Check the School Calendar regularly for upcoming assemblies, exams, and holiday schedules.',
                        'audience' => AnnouncementAudience::AllSchool,
                        'is_pinned' => true,
                        'published_at' => now()->subHour(),
                    ],
                );
            });
        });
    }
}
