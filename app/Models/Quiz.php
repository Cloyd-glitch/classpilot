<?php

namespace App\Models;

use App\Enums\QuizStatus;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\QuizFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'school_id',
    'school_class_id',
    'created_by_user_id',
    'title',
    'topic',
    'question_types',
    'status',
    'question_count',
    'model',
    'error_message',
])]
class Quiz extends Model
{
    /** @use HasFactory<QuizFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * @return array{status: QuizStatus::class, question_types: 'array', question_count: 'integer'}
     */
    protected function casts(): array
    {
        return [
            'status' => QuizStatus::class,
            'question_types' => 'array',
            'question_count' => 'integer',
        ];
    }

    public function isReady(): bool
    {
        return $this->status === QuizStatus::Completed && $this->question_count > 0;
    }

    /**
     * @return BelongsTo<SchoolClass, $this>
     */
    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<QuizQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('sort_order');
    }
}
