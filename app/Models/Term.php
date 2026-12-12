<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Database\Factories\TermFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['school_id', 'school_year_id', 'name', 'sequence', 'starts_on', 'ends_on', 'is_current'])]
class Term extends Model
{
    /** @use HasFactory<TermFactory> */
    use BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @return array{sequence: 'integer', starts_on: 'date', ends_on: 'date', is_current: 'boolean'}
     */
    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return HasMany<SchoolClass, $this>
     */
    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }
}
