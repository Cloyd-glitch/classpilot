<?php

namespace App\Services\Communication;

use App\Enums\AnnouncementAudience;
use App\Enums\EnrollmentStatus;
use App\Models\Announcement;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\SchoolEvent;
use App\Models\Scopes\SchoolScope;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;

class TenantScopeVisibility
{
    /**
     * Section IDs the user is directly associated with (adviser, teacher, student, or parent).
     *
     * @return list<int>
     */
    public function visibleSectionIdsFor(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        if ($user->isSchoolAdmin()) {
            return Section::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        if ($user->isTeacher()) {
            $advised = Section::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('adviser_user_id', $user->id)
                ->pluck('id')
                ->all();

            $taughtSections = SchoolClass::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('teacher_id', $user->id)
                ->pluck('section_id')
                ->all();

            return array_values(array_unique(array_map('intval', [...$advised, ...$taughtSections])));
        }

        $studentIds = $this->associatedStudentIdsFor($user);

        if ($studentIds === []) {
            return [];
        }

        $sectionIds = Student::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $user->school_id)
            ->whereIn('id', $studentIds)
            ->whereNotNull('section_id')
            ->pluck('section_id')
            ->all();

        $enrolledSectionIds = SchoolClass::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $user->school_id)
            ->whereIn('id', $this->visibleClassIdsFor($user))
            ->pluck('section_id')
            ->all();

        return array_values(array_unique(array_map('intval', [...$sectionIds, ...$enrolledSectionIds])));
    }

    /**
     * Class IDs the user teaches or is enrolled in (student / parent).
     *
     * @return list<int>
     */
    public function visibleClassIdsFor(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        if ($user->isSchoolAdmin()) {
            return SchoolClass::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        if ($user->isTeacher()) {
            return SchoolClass::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('teacher_id', $user->id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        $studentIds = $this->associatedStudentIdsFor($user);

        if ($studentIds === []) {
            return [];
        }

        return Enrollment::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $user->school_id)
            ->where('status', EnrollmentStatus::Enrolled->value)
            ->whereIn('student_id', $studentIds)
            ->pluck('school_class_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Section IDs a user is allowed to manage events/announcements for.
     *
     * @return list<int>
     */
    public function manageableSectionIdsFor(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        if ($user->isSchoolAdmin()) {
            return $this->visibleSectionIdsFor($user);
        }

        if ($user->isTeacher()) {
            return Section::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('adviser_user_id', $user->id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return [];
    }

    /**
     * Class IDs a user is allowed to manage events/announcements for.
     *
     * @return list<int>
     */
    public function manageableClassIdsFor(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        if ($user->isSchoolAdmin() || $user->isTeacher()) {
            return $this->visibleClassIdsFor($user);
        }

        return [];
    }

    public function canViewEvent(User $user, SchoolEvent $event): bool
    {
        if (! $user->is_active || $user->school_id === null || $user->school_id !== $event->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if ($event->created_by_user_id === $user->id) {
            return true;
        }

        if ($event->school_class_id !== null) {
            return in_array((int) $event->school_class_id, $this->visibleClassIdsFor($user), true);
        }

        if ($event->section_id !== null) {
            return in_array((int) $event->section_id, $this->visibleSectionIdsFor($user), true);
        }

        return true;
    }

    public function canManageEventScope(User $user, ?int $sectionId, ?int $schoolClassId): bool
    {
        if (! $user->is_active || $user->school_id === null) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if (! $user->isTeacher()) {
            return false;
        }

        if ($schoolClassId !== null) {
            return in_array($schoolClassId, $this->manageableClassIdsFor($user), true);
        }

        if ($sectionId !== null) {
            return in_array($sectionId, $this->manageableSectionIdsFor($user), true);
        }

        return false;
    }

    public function canViewAnnouncement(User $user, Announcement $announcement): bool
    {
        if (! $user->is_active || $user->school_id === null || $user->school_id !== $announcement->school_id) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        $isPublished = $announcement->published_at !== null && $announcement->published_at->lessThanOrEqualTo(now());

        if (! $isPublished && $announcement->author_user_id !== $user->id) {
            return false;
        }

        if ($announcement->author_user_id === $user->id) {
            return true;
        }

        return match ($announcement->audience) {
            AnnouncementAudience::AllSchool => true,
            AnnouncementAudience::StaffOnly => $user->isTeacher(),
            AnnouncementAudience::StudentsAndParents => $user->isStudent() || $user->isParent(),
            AnnouncementAudience::Section => $announcement->section_id !== null
                && in_array((int) $announcement->section_id, $this->visibleSectionIdsFor($user), true),
            AnnouncementAudience::SchoolClass => $announcement->school_class_id !== null
                && in_array((int) $announcement->school_class_id, $this->visibleClassIdsFor($user), true),
        };
    }

    public function canManageAnnouncementScope(
        User $user,
        AnnouncementAudience $audience,
        ?int $sectionId,
        ?int $schoolClassId,
    ): bool {
        if (! $user->is_active || $user->school_id === null) {
            return false;
        }

        if ($user->isSchoolAdmin()) {
            return true;
        }

        if (! $user->isTeacher()) {
            return false;
        }

        return match ($audience) {
            AnnouncementAudience::SchoolClass => $schoolClassId !== null
                && in_array($schoolClassId, $this->manageableClassIdsFor($user), true),
            AnnouncementAudience::Section => $sectionId !== null
                && in_array($sectionId, $this->manageableSectionIdsFor($user), true),
            default => false,
        };
    }

    /**
     * @return list<int>
     */
    public function associatedStudentIdsFor(User $user): array
    {
        if ($user->school_id === null) {
            return [];
        }

        if ($user->isStudent()) {
            return Student::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('user_id', $user->id)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        if ($user->isParent()) {
            $guardianIds = Guardian::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_id', $user->school_id)
                ->where('user_id', $user->id)
                ->pluck('id')
                ->all();

            if ($guardianIds === []) {
                return [];
            }

            return Student::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('students.school_id', $user->school_id)
                ->whereHas('guardians', static fn ($query) => $query
                    ->withoutGlobalScope(SchoolScope::class)
                    ->where('guardians.school_id', $user->school_id)
                    ->whereIn('guardians.id', $guardianIds))
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        return [];
    }
}
