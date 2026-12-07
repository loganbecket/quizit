<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keep what each question asked and what the student answered, so that a finished
     * test can be reviewed later. Tests taken before this have none of it.
     */
    public function up(): void
    {
        Schema::table('test_attempt_answers', function (Blueprint $table) {
            $table->unsignedInteger('position')->nullable()->after('question_kind');
            $table->string('answer_side', 12)->nullable()->after('position');
            $table->text('given_answer')->nullable()->after('answer_side');
            $table->text('shown_answer')->nullable()->after('given_answer');
            $table->json('options')->nullable()->after('shown_answer');
            $table->boolean('accepted_by_grader')->default(false)->after('correct');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('test_attempt_answers', function (Blueprint $table) {
            $table->dropColumn(['position', 'answer_side', 'given_answer', 'shown_answer', 'options', 'accepted_by_grader']);
        });
    }
};
