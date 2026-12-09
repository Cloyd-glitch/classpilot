<?php

namespace App\Enums;

enum ReportType: string
{
    case ReportCard = 'report_card';
    case AttendanceSummary = 'attendance_summary';

    public function label(): string
    {
        return match ($this) {
            self::ReportCard => 'Report card',
            self::AttendanceSummary => 'Attendance summary',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
