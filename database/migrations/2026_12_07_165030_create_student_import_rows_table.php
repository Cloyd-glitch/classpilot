<?php

use App\Enums\StudentImportRowStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('student_import_id')->constrained('student_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->jsonb('raw_data');
            $table->jsonb('normalized_data')->nullable();
            $table->jsonb('errors')->nullable();
            $table->boolean('is_valid')->default(false);
            $table->string('status', 24)->default(StudentImportRowStatus::Pending->value);
            $table->timestamps();

            $table->index(['school_id', 'student_import_id', 'is_valid']);
            $table->index(['school_id', 'student_import_id', 'row_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_import_rows');
    }
};
