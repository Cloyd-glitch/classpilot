<?php

namespace Database\Factories;

use App\Models\Assessment;
use App\Models\AssessmentCategory;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'school_class_id' => fn (array $attributes): int => SchoolClass::factory()->create([
                'school_id' => $attributes['school_id'],
            ])->id,
            'assessment_category_id' => fn (array $attributes): int => AssessmentCategory::factory()->create([
                'school_id' => $attributes['school_id'],
                'school_class_id' => $attributes['school_class_id'],
            ])->id,
            'title' => 'Assessment '.fake()->unique()->numberBetween(1, 999),
            'max_points' => 100.00,
            'due_date' => now()->addDays(7)->toDateString(),
            'is_published' => true,
        ];
    }

    public function forCategory(AssessmentCategory $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'school_id' => $category->school_id,
            'school_class_id' => $category->school_class_id,
            'assessment_category_id' => $category->id,
        ]);
    }

    public function forClass(SchoolClass $schoolClass): static
    {
        return $this->state(function (array $attributes) use ($schoolClass): array {
            $category = AssessmentCategory::query()
                ->withoutGlobalScope(SchoolScope::class)
                ->where('school_class_id', $schoolClass->id)
                ->first();

            return [
                'school_id' => $schoolClass->school_id,
                'school_class_id' => $schoolClass->id,
                'assessment_category_id' => $category?->id ?? AssessmentCategory::factory()->forClass($schoolClass),
            ];
        });
    }
}
