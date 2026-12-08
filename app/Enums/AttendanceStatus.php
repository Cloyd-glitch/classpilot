<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return match ($this) {
            self::Present => 'Present',
            self::Late => 'Late',
            self::Absent => 'Absent',
            self::Excused => 'Excused',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Present => 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]',
            self::Late => 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning)]',
            self::Absent => 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger)]',
            self::Excused => 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $status): string => $status->value,
            self::cases(),
        );
    }
}
