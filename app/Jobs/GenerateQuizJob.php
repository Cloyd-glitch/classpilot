<?php

namespace App\Jobs;

use App\Enums\QuizStatus;
use App\Models\Quiz;
use App\Models\School;
use App\Models\Scopes\SchoolScope;
use App\Services\Quizzes\QuizGeneratorService;
use App\Services\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateQuizJob implements ShouldQueue
{
    use Queueable;

    public const FAILURE_MESSAGE = 'The quiz could not be generated. Please try again.';

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        public readonly int $quizId,
        public readonly int $schoolId,
    ) {}

    public function handle(TenantContext $tenantContext, QuizGeneratorService $generator): void
    {
        $school = School::query()->findOrFail($this->schoolId);

        $tenantContext->runForSchool($school, function () use ($generator): void {
            $quiz = Quiz::query()->find($this->quizId);

            if ($quiz === null || $quiz->status !== QuizStatus::Pending) {
                return;
            }

            $quiz->update(['status' => QuizStatus::Processing]);

            try {
                $generator->generate($quiz);
            } catch (Throwable $exception) {
                report($exception);
                $this->markFailed();
            }
        });
    }

    /**
     * Covers failures outside handle(), such as a worker timeout.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markFailed();
    }

    private function markFailed(): void
    {
        Quiz::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->schoolId)
            ->whereKey($this->quizId)
            ->where('status', '!=', QuizStatus::Completed)
            ->update([
                'status' => QuizStatus::Failed,
                'error_message' => self::FAILURE_MESSAGE,
            ]);
    }
}
