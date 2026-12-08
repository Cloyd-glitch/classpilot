<?php

namespace App\Enums;

enum AnnouncementAudience: string
{
    case AllSchool = 'all_school';
    case StaffOnly = 'staff_only';
    case StudentsAndParents = 'students_and_parents';
    case Section = 'section';
    case SchoolClass = 'school_class';

    public function label(): string
    {
        return match ($this) {
            self::AllSchool => 'All School',
            self::StaffOnly => 'Staff Only',
            self::StudentsAndParents => 'Students & Parents',
            self::Section => 'Specific Section',
            self::SchoolClass => 'Specific Class',
        };
    }

    public function isSchoolWide(): bool
    {
        return in_array($this, [
            self::AllSchool,
            self::StaffOnly,
            self::StudentsAndParents,
        ], true);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $audience): string => $audience->value,
            self::cases(),
        );
    }
}
