<?php

namespace App\Services\Communication;

use App\Enums\AnnouncementAudience;
use App\Enums\EnrollmentStatus;
use App\Enums\StudentStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Scopes\SchoolScope;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Str;

class AudienceRecipientResolver
{
    /**
     * Resolve deduplicated email addresses for an announcement's audience.
     *
     * @return list<string>
     */
    public function forAnnouncement(Announcement $announcement): array
    {
        $schoolId = (int) $announcement->school_id;

        return match ($announcement->audience) {
            AnnouncementAudience::AllSchool => $this->allSchoolEmails($schoolId),
            AnnouncementAudience::StaffOnly => $this->staffEmails($schoolId),
            AnnouncementAudience::StudentsAndParents => $this->studentsAndParentsEmails($schoolId),
            AnnouncementAudience::Section => $announcement->section_id !== null
                ? $this->sectionEmails($schoolId, (int) $announcement->section_id)
                : [],
            AnnouncementAudience::SchoolClass => $announcement->school_class_id !== null
                ? $this->classEmails($schoolId, (int) $announcement->school_class_id)
                : [],
        };
    }

    /**
     * Resolve deduplicated email addresses for a calendar event's scope.
     *
     * @return list<string>
     */
    public function forEvent(SchoolEvent $event): array
    {
        $schoolId = (int) $event->school_id;

        if ($event->school_class_id !== null) {
            return $this->classEmails($schoolId, (int) $event->school_class_id);
        }

        if ($event->section_id !== null) {
            return $this->sectionEmails($schoolId, (int) $event->section_id);
        }

        return $this->allSchoolEmails($schoolId);
    }

    /**
     * @return list<string>
     */
    private function allSchoolEmails(int $schoolId): array
    {
        $userEmails = User::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->pluck('email')
            ->all();

        $studentEmails = Student::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('status', StudentStatus::Active->value)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        $guardianEmails = Guardian::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        return $this->normalizeEmails([...$userEmails, ...$studentEmails, ...$guardianEmails]);
    }

    /**
     * @return list<string>
     */
    private function staffEmails(int $schoolId): array
    {
        $emails = User::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('role', [UserRole::SchoolAdmin->value, UserRole::Teacher->value])
            ->pluck('email')
            ->all();

        return $this->normalizeEmails($emails);
    }

    /**
     * @return list<string>
     */
    private function studentsAndParentsEmails(int $schoolId): array
    {
        $userEmails = User::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Student->value, UserRole::Parent->value])
            ->pluck('email')
            ->all();

        $studentEmails = Student::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('status', StudentStatus::Active->value)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        $guardianEmails = Guardian::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->whereNotNull('email')
            ->pluck('email')
            ->all();

        return $this->normalizeEmails([...$userEmails, ...$studentEmails, ...$guardianEmails]);
    }

    /**
     * @return list<string>
     */
    private function sectionEmails(int $schoolId, int $sectionId): array
    {
        $section = Section::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->find($sectionId);

        if ($section === null) {
            return [];
        }

        $emails = [];

        if ($section->adviser_user_id !== null) {
            $adviserEmail = User::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $schoolId)
                ->where('is_active', true)
                ->where('id', $section->adviser_user_id)
                ->value('email');

            if (is_string($adviserEmail)) {
                $emails[] = $adviserEmail;
            }
        }

        $students = Student::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('section_id', $sectionId)
            ->where('status', StudentStatus::Active->value)
            ->with([
                'user' => static fn ($query) => $query->withoutGlobalScope(SchoolScope::class),
                'guardians' => static fn ($query) => $query
                    ->withoutGlobalScope(SchoolScope::class)
                    ->where('guardians.school_id', $schoolId)
                    ->with(['user' => static fn ($u) => $u->withoutGlobalScope(SchoolScope::class)]),
            ])
            ->get();

        return $this->collectStudentAndGuardianEmails($students, $emails);
    }

    /**
     * @return list<string>
     */
    private function classEmails(int $schoolId, int $schoolClassId): array
    {
        $schoolClass = SchoolClass::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->with(['teacher' => static fn ($query) => $query->withoutGlobalScope(SchoolScope::class)])
            ->find($schoolClassId);

        if ($schoolClass === null) {
            return [];
        }

        $emails = [];

        if ($schoolClass->teacher !== null && $schoolClass->teacher->is_active) {
            $emails[] = $schoolClass->teacher->email;
        }

        $enrolledStudentIds = Enrollment::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('school_class_id', $schoolClassId)
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->pluck('student_id')
            ->all();

        if ($enrolledStudentIds === []) {
            return $this->normalizeEmails($emails);
        }

        $students = Student::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->where('status', StudentStatus::Active->value)
            ->whereIn('id', $enrolledStudentIds)
            ->with([
                'user' => static fn ($query) => $query->withoutGlobalScope(SchoolScope::class),
                'guardians' => static fn ($query) => $query
                    ->withoutGlobalScope(SchoolScope::class)
                    ->where('guardians.school_id', $schoolId)
                    ->with(['user' => static fn ($u) => $u->withoutGlobalScope(SchoolScope::class)]),
            ])
            ->get();

        return $this->collectStudentAndGuardianEmails($students, $emails);
    }

    /**
     * @param  iterable<int, Student>  $students
     * @param  list<string>  $seedEmails
     * @return list<string>
     */
    private function collectStudentAndGuardianEmails(iterable $students, array $seedEmails = []): array
    {
        $emails = $seedEmails;

        foreach ($students as $student) {
            if (is_string($student->email)) {
                $emails[] = $student->email;
            }

            if ($student->user !== null && $student->user->is_active) {
                $emails[] = $student->user->email;
            }

            foreach ($student->guardians as $guardian) {
                if (is_string($guardian->email)) {
                    $emails[] = $guardian->email;
                }

                if ($guardian->user !== null && $guardian->user->is_active) {
                    $emails[] = $guardian->user->email;
                }
            }
        }

        return $this->normalizeEmails($emails);
    }

    /**
     * @param  array<int, mixed>  $rawEmails
     * @return list<string>
     */
    private function normalizeEmails(array $rawEmails): array
    {
        $normalized = [];

        foreach ($rawEmails as $email) {
            if (! is_string($email)) {
                continue;
            }

            $clean = Str::lower(trim($email));

            if ($clean === '' || filter_var($clean, FILTER_VALIDATE_EMAIL) === false) {
                continue;
            }

            $normalized[$clean] = $clean;
        }

        $result = array_values($normalized);
        sort($result);

        return $result;
    }
}
