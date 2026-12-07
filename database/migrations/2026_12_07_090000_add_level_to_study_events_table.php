<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A student can set a term's level by hand. That event stores the level that it sets.
     */
    public function up(): void
    {
        Schema::table('study_events', function (Blueprint $table) {
            $table->string('level', 20)->nullable()->after('correct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('study_events', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
