<?php

use App\Enums\UserRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('school_id')
                ->nullable()
                ->after('id')
                ->constrained('schools')
                ->cascadeOnDelete();
            $table->string('role', 32)
                ->default(UserRole::Student->value)
                ->after('password')
                ->index();
            $table->boolean('is_active')
                ->default(true)
                ->after('role');
            $table->softDeletes();

            $table->index(['school_id', 'role']);
            $table->index(['school_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['school_id', 'role']);
            $table->dropIndex(['school_id', 'is_active']);
            $table->dropConstrainedForeignId('school_id');
            $table->dropColumn(['role', 'is_active']);
            $table->dropSoftDeletes();
        });
    }
};
