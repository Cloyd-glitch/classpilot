<?php

use App\Enums\GradeComputationMode;
use App\Enums\MissingScorePolicy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('term_grade_formulas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();
            $table->string('name', 80)->default('Standard Weighted Formula');
            $table->string('computation_mode', 32)->default(GradeComputationMode::WeightedCategories->value);
            $table->string('missing_score_policy', 16)->default(MissingScorePolicy::Exclude->value);
            $table->unsignedSmallInteger('round_precision')->default(2);
            $table->jsonb('letter_scale');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'school_class_id']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX term_grade_formulas_school_default_unique ON term_grade_formulas (school_id) WHERE school_class_id IS NULL AND deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX term_grade_formulas_class_override_unique ON term_grade_formulas (school_id, school_class_id) WHERE school_class_id IS NOT NULL AND deleted_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('term_grade_formulas');
    }
};
