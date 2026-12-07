<?php

namespace App\Enums;

enum StudentImportRowStatus: string
{
    case Pending = 'pending';
    case Imported = 'imported';
    case Error = 'error';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Imported => 'Imported',
            self::Error => 'Error',
            self::Skipped => 'Skipped',
        };
    }
}
