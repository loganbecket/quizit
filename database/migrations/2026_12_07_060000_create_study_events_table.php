<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every time a student shows whether they know a term: a test question, a learn mode
     * question, or a flashcard sorted into "know it" or "still learning". Together they
     * decide how well the student knows the term.
     */
    public function up(): void
    {
        Schema::create('study_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('vocabulary_word_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('source', 20);
            $table->string('question_kind', 20)->nullable();
            $table->boolean('correct');
            $table->timestamp('created_at')->nullable();

            $table->index(['user_id', 'card_id']);
            $table->index(['user_id', 'vocabulary_word_id']);
        });

        // Tests taken so far count too.
        $answers = DB::table('test_attempt_answers')
            ->join('test_attempts', 'test_attempts.id', '=', 'test_attempt_answers.test_attempt_id')
            ->where(fn ($query) => $query->whereNotNull('test_attempt_answers.card_id')->orWhereNotNull('test_attempt_answers.vocabulary_word_id'))
            ->orderBy('test_attempt_answers.id')
            ->get([
                'test_attempts.user_id',
                'test_attempt_answers.card_id',
                'test_attempt_answers.vocabulary_word_id',
                'test_attempt_answers.question_kind',
                'test_attempt_answers.correct',
                'test_attempts.created_at',
            ]);

        foreach ($answers->chunk(200) as $chunk) {
            DB::table('study_events')->insert($chunk->map(fn ($answer): array => [
                'user_id' => $answer->user_id,
                'card_id' => $answer->card_id,
                'vocabulary_word_id' => $answer->vocabulary_word_id,
                'source' => 'test',
                'question_kind' => $answer->question_kind,
                'correct' => (bool) $answer->correct,
                'created_at' => $answer->created_at,
            ])->all());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_events');
    }
};
