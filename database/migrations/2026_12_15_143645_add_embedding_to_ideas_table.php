<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The idea's "meaning" as a list of numbers (an embedding).
     * Stored as JSON so it works on SQLite and MySQL without extensions.
     */
    public function up(): void
    {
        Schema::table('ideas', function (Blueprint $table) {
            $table->json('embedding')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ideas', function (Blueprint $table) {
            $table->dropColumn('embedding');
        });
    }
};
