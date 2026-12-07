<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finished games of match, for each student's best time on each deck.
     */
    public function up(): void
    {
        Schema::create('match_games', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('matchable');
            $table->unsignedTinyInteger('pair_count');
            $table->unsignedInteger('milliseconds');
            $table->unsignedSmallInteger('mistakes');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'matchable_type', 'matchable_id', 'pair_count']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('match_games');
    }
};
