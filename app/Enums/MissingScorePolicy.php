<?php

namespace App\Enums;

enum MissingScorePolicy: string
{
    case Exclude = 'exclude';
    case Zero = 'zero';

    public function label(): string
    {
        return match ($this) {
            self::Exclude => 'Exclude ungraded assessments',
            self::Zero => 'Count ungraded as zero',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(
            static fn (self $policy): string => $policy->value,
            self::cases(),
        );
    }
}
