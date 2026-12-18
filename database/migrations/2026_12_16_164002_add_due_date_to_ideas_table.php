<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An optional target date for each idea, plus two columns that remember
     * which reminders were already sent (so nobody is reminded twice).
     */
    public function up(): void
    {
        Schema::table('ideas', function (Blueprint $table) {
            $table->date('due_on')->nullable();
            $table->timestamp('reminded_due_soon_at')->nullable();
            $table->timestamp('reminded_overdue_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ideas', function (Blueprint $table) {
            $table->dropColumn(['due_on', 'reminded_due_soon_at', 'reminded_overdue_at']);
        });
    }
};
