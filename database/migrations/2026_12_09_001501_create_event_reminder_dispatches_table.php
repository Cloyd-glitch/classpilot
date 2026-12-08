<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_reminder_dispatches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('school_event_id')->constrained('school_events')->cascadeOnDelete();
            $table->date('occurrence_date');
            $table->timestamp('sent_at');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();

            $table->unique(['school_event_id', 'occurrence_date'], 'event_reminder_dispatches_unique');
            $table->index(['school_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_reminder_dispatches');
    }
};
