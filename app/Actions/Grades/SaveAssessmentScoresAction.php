<?php

namespace App\Actions\Grades;

use App\Enums\EnrollmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAssessmentScoresAction
{
    /**
     * Save or update student scores across assessments in a class with audit logging.
     *
     * @param  array<int, array<int, array{points_earned?: string|float|int|null, is_excused?: bool, remarks?: string|null}>>  $matrix
     *
     * @throws ValidationException
     */
    public function execute(SchoolClass $schoolClass, User $actor, array $matrix): int
    {
        $enrolledIds = Enrollment::query()
            ->where('school_class_id', $schoolClass->id)
            ->where('status', EnrollmentStatus::Enrolled)
            ->pluck('student_id')
            ->all();

        $assessments = Assessment::query()
            ->where('school_class_id', $schoolClass->id)
            ->get()
            ->keyBy('id');

        foreach ($matrix as $assessmentId => $studentEntries) {
            /** @var Assessment|null $assessment */
            $assessment = $assessments->get((int) $assessmentId);

            if ($assessment === null) {
                throw ValidationException::withMessages([
                    'scores' => 'One or more assessments do not belong to this class.',
                ]);
            }

            foreach ($studentEntries as $studentId => $entry) {
                if (! in_array((int) $studentId, $enrolledIds, true)) {
                    throw ValidationException::withMessages([
                        'scores' => 'One or more students are not actively enrolled in this class.',
                    ]);
                }

                $rawPoints = $entry['points_earned'] ?? null;
                $isExcused = (bool) ($entry['is_excused'] ?? false);

                if (! $isExcused && $rawPoints !== null && $rawPoints !== '') {
                    if (! is_numeric($rawPoints)) {
                        throw ValidationException::withMessages([
                            'scores' => "Invalid numeric score for {$assessment->title}.",
                        ]);
                    }

                    $points = (float) $rawPoints;

                    if ($points < 0.0 || $points > (float) $assessment->max_points) {
                        throw ValidationException::withMessages([
                            'scores' => "Score for {$assessment->title} must be between 0 and {$assessment->max_points}.",
                        ]);
                    }
                }
            }
        }

        return DB::transaction(function () use ($schoolClass, $actor, $matrix): int {
            $savedCount = 0;

            foreach ($matrix as $assessmentId => $studentEntries) {
                foreach ($studentEntries as $studentId => $entry) {
                    $rawPoints = $entry['points_earned'] ?? null;
                    $isExcused = (bool) ($entry['is_excused'] ?? false);
                    $points = (! $isExcused && $rawPoints !== null && $rawPoints !== '')
                        ? round((float) $rawPoints, 2)
                        : null;
                    $remarks = isset($entry['remarks']) && trim((string) $entry['remarks']) !== ''
                        ? trim((string) $entry['remarks'])
                        : null;

                    $existing = AssessmentScore::query()
                        ->where('assessment_id', (int) $assessmentId)
                        ->where('student_id', (int) $studentId)
                        ->first();

                    if ($existing === null && $points === null && ! $isExcused && $remarks === null) {
                        continue;
                    }

                    $score = $existing ?? new AssessmentScore([
                        'school_id' => $schoolClass->school_id,
                        'assessment_id' => (int) $assessmentId,
                        'student_id' => (int) $studentId,
                    ]);

                    $score->points_earned = $points;
                    $score->is_excused = $isExcused;
                    $score->remarks = $remarks;
                    $score->graded_by_user_id = $actor->id;
                    $score->graded_at = now();
                    $score->save();
                    $savedCount++;
                }
            }

            return $savedCount;
        });
    }
}
