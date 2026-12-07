<?php

namespace App\Enums;

enum StudentImportStatus: string
{
    case PendingPreview = 'pending_preview';
    case PreviewReady = 'preview_ready';
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::PendingPreview => 'Parsing preview...',
            self::PreviewReady => 'Preview ready',
            self::Processing => 'Importing students...',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function isInProgress(): bool
    {
        return $this === self::PendingPreview || $this === self::Processing;
    }
}
