<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Composite B-tree index for the progress queries:
     * "count steps of idea X where completed = ?" and
     * "lowest open step id per idea" both start with idea_id, then completed.
     */
    public function up(): void
    {
        Schema::table('steps', function (Blueprint $table) {
            $table->index(['idea_id', 'completed']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('steps', function (Blueprint $table) {
            $table->dropIndex(['idea_id', 'completed']);
        });
    }
};
