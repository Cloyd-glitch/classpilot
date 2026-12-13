<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\AssessmentScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'school_id',
    'assessment_id',
    'student_id',
    'points_earned',
    'is_excused',
    'remarks',
    'graded_by_user_id',
    'graded_at',
])]
class AssessmentScore extends Model
{
    /** @use HasFactory<AssessmentScoreFactory> */
    use Auditable, BelongsToSchool, HasFactory, SoftDeletes;

    /**
     * @return array{points_earned: 'float', is_excused: 'boolean', graded_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'points_earned' => 'float',
            'is_excused' => 'boolean',
            'graded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by_user_id');
    }
}
