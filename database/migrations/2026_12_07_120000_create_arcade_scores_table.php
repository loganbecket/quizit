<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finished arcade games, for each student's high score on each deck.
     */
    public function up(): void
    {
        Schema::create('arcade_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('scorable');
            $table->string('game', 20);
            $table->unsignedInteger('score');
            $table->unsignedSmallInteger('correct');
            $table->unsignedSmallInteger('missed');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'scorable_type', 'scorable_id', 'game']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arcade_scores');
    }
};
