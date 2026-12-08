<?php

namespace App\Enums;

enum GradeComputationMode: string
{
    case WeightedCategories = 'weighted_categories';
    case TotalPoints = 'total_points';

    public function label(): string
    {
        return match ($this) {
            self::WeightedCategories => 'Weighted Categories',
            self::TotalPoints => 'Total Points',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $mode): string => $mode->value,
            self::cases(),
        );
    }
}
