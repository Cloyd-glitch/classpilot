<?php

namespace App\Enums;

enum ReportExportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Queued',
            self::Processing => 'Generating...',
            self::Completed => 'Ready',
            self::Failed => 'Failed',
        };
    }

    public function isInProgress(): bool
    {
        return $this === self::Pending || $this === self::Processing;
    }
}
