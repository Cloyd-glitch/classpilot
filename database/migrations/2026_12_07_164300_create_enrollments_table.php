<?php

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 24)->default(EnrollmentStatus::Enrolled->value);
            $table->timestamp('enrolled_at');
            $table->timestamp('dropped_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'school_class_id', 'status']);
            $table->index(['school_id', 'student_id', 'status']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX enrollments_school_class_student_unique ON enrollments (school_id, school_class_id, student_id) WHERE deleted_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
