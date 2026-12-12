<?php

namespace App\Models;

use App\Enums\GuardianRelationship;
use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Relations\Pivot;

class GuardianStudent extends Pivot
{
    use BelongsToSchool;

    protected $table = 'guardian_student';

    public $incrementing = true;

    /**
     * @return array{relationship: GuardianRelationship::class, is_primary: 'boolean'}
     */
    protected function casts(): array
    {
        return [
            'relationship' => GuardianRelationship::class,
            'is_primary' => 'boolean',
        ];
    }
}
