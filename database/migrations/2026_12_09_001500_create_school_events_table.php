<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('school_year_id')->nullable()->constrained('school_years')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->string('location', 160)->nullable();
            $table->string('category', 32)->default('school_event');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_all_day')->default(false);
            $table->string('recurrence_frequency', 16)->default('none');
            $table->unsignedSmallInteger('recurrence_interval')->default(1);
            $table->date('recurrence_until')->nullable();
            $table->unsignedSmallInteger('recurrence_count')->nullable();
            $table->boolean('send_reminder_email')->default(false);
            $table->unsignedSmallInteger('reminder_minutes_before')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'starts_at']);
            $table->index(['school_id', 'school_class_id']);
            $table->index(['school_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_events');
    }
};
