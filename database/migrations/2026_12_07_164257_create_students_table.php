<?php

use App\Enums\StudentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->string('student_number', 48);
            $table->string('first_name', 80);
            $table->string('last_name', 80);
            $table->string('email')->nullable();
            $table->string('status', 24)->default(StudentStatus::Active->value);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'section_id']);
            $table->index(['school_id', 'last_name', 'first_name']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('CREATE UNIQUE INDEX students_school_number_unique ON students (school_id, student_number) WHERE deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX students_school_email_unique ON students (school_id, email) WHERE email IS NOT NULL AND deleted_at IS NULL');
            DB::statement('CREATE UNIQUE INDEX students_school_user_unique ON students (school_id, user_id) WHERE user_id IS NOT NULL AND deleted_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
