<?php

namespace App\Enums;

enum EventCategory: string
{
    case SchoolEvent = 'school_event';
    case Holiday = 'holiday';
    case Exam = 'exam';
    case ClassSession = 'class_session';
    case Meeting = 'meeting';

    public function label(): string
    {
        return match ($this) {
            self::SchoolEvent => 'School Event',
            self::Holiday => 'Holiday',
            self::Exam => 'Exam',
            self::ClassSession => 'Class Session',
            self::Meeting => 'Meeting',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::SchoolEvent => 'border-[var(--cp-primary)] bg-[var(--cp-primary-soft)] text-[var(--cp-primary)]',
            self::Holiday => 'border-[var(--cp-success)] bg-[var(--cp-success-soft)] text-[var(--cp-success)]',
            self::Exam => 'border-[var(--cp-danger)] bg-[var(--cp-danger-soft)] text-[var(--cp-danger)]',
            self::ClassSession => 'border-[var(--cp-border)] bg-[var(--cp-surface-muted)] text-[var(--cp-text)]',
            self::Meeting => 'border-[var(--cp-warning)] bg-[var(--cp-warning-soft)] text-[var(--cp-warning)]',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $category): string => $category->value,
            self::cases(),
        );
    }
}
