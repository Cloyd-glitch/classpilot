<?php

namespace App\Models;

use App\Enums\QuizQuestionType;
use App\Models\Concerns\BelongsToSchool;
use Database\Factories\QuizQuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'school_id',
    'quiz_id',
    'type',
    'prompt',
    'options',
    'correct_answer',
    'explanation',
    'points',
    'sort_order',
])]
class QuizQuestion extends Model
{
    /** @use HasFactory<QuizQuestionFactory> */
    use BelongsToSchool, HasFactory;

    /**
     * @return array{type: QuizQuestionType::class, options: 'array', points: 'integer', sort_order: 'integer'}
     */
    protected function casts(): array
    {
        return [
            'type' => QuizQuestionType::class,
            'options' => 'array',
            'points' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Quiz, $this>
     */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }
}
