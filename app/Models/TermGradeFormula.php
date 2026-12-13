<?php

namespace App\Models;

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\TermGradeFormulaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'school_id',
    'school_class_id',
    'name',
    'computation_mode',
    'missing_score_policy',
    'round_precision',
    'letter_scale',
    'is_active',
])]
class TermGradeFormula extends Model
{
    /** @use HasFactory<TermGradeFormulaFactory> */
    use Auditable, BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @var list<array{min: float|int, grade: string}>
     */
    public const DEFAULT_LETTER_SCALE = [
        ['min' => 93, 'grade' => 'A'],
        ['min' => 90, 'grade' => 'A-'],
        ['min' => 87, 'grade' => 'B+'],
        ['min' => 83, 'grade' => 'B'],
        ['min' => 80, 'grade' => 'B-'],
        ['min' => 77, 'grade' => 'C+'],
        ['min' => 73, 'grade' => 'C'],
        ['min' => 70, 'grade' => 'C-'],
        ['min' => 60, 'grade' => 'D'],
        ['min' => 0, 'grade' => 'F'],
    ];

    /**
     * @return array{computation_mode: GradeComputationMode::class, missing_score_policy: MissingScorePolicy::class, round_precision: 'integer', letter_scale: 'array', is_active: 'boolean'}
     */
    protected function casts(): array
    {
        return [
            'computation_mode' => GradeComputationMode::class,
            'missing_score_policy' => MissingScorePolicy::class,
            'round_precision' => 'integer',
            'letter_scale' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * Build an unsaved fallback formula when a school has not customized one yet.
     */
    public static function defaultInstance(int $schoolId): self
    {
        return new self([
            'school_id' => $schoolId,
            'name' => 'Default Weighted Formula',
            'computation_mode' => GradeComputationMode::WeightedCategories,
            'missing_score_policy' => MissingScorePolicy::Exclude,
            'round_precision' => 2,
            'letter_scale' => self::DEFAULT_LETTER_SCALE,
            'is_active' => true,
        ]);
    }
}
