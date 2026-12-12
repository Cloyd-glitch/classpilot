<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Database\Factories\SchoolYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['school_id', 'name', 'starts_on', 'ends_on', 'is_current'])]
class SchoolYear extends Model
{
    /** @use HasFactory<SchoolYearFactory> */
    use BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @return array{starts_on: 'date', ends_on: 'date', is_current: 'boolean'}
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_current' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Term, $this>
     */
    public function terms(): HasMany
    {
        return $this->hasMany(Term::class)->orderBy('sequence');
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }
}
