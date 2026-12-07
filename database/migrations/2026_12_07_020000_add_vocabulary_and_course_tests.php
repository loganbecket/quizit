<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A course gets a vocabulary list, sets can include words from it, and a course can
     * have saved tests that mix sets and vocabulary. A test attempt now belongs to
     * whatever was tested: a set, a saved course test, or a course's vocabulary.
     */
    public function up(): void
    {
        Schema::create('vocabulary_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('term', 500);
            $table->text('definition');
            $table->timestamps();
        });

        Schema::create('study_set_vocabulary_word', function (Blueprint $table) {
            $table->foreignId('study_set_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vocabulary_word_id')->constrained()->cascadeOnDelete();
            $table->primary(['study_set_id', 'vocabulary_word_id']);
        });

        Schema::create('course_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('selection');
            $table->timestamps();
        });

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->string('testable_type')->nullable()->after('id');
            $table->unsignedBigInteger('testable_id')->nullable()->after('testable_type');
            $table->index(['testable_type', 'testable_id']);
        });

        DB::table('test_attempts')->update([
            'testable_type' => 'study_set',
            'testable_id' => DB::raw('study_set_id'),
        ]);

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('study_set_id');
        });

        Schema::table('test_attempt_answers', function (Blueprint $table) {
            $table->foreignId('vocabulary_word_id')->nullable()->after('card_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations. Attempts on anything but a set are deleted.
     */
    public function down(): void
    {
        Schema::table('test_attempt_answers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vocabulary_word_id');
        });

        DB::table('test_attempts')->where('testable_type', '!=', 'study_set')->delete();

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->foreignId('study_set_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        DB::table('test_attempts')->update(['study_set_id' => DB::raw('testable_id')]);

        Schema::table('test_attempts', function (Blueprint $table) {
            $table->dropIndex(['testable_type', 'testable_id']);
            $table->dropColumn(['testable_type', 'testable_id']);
        });

        Schema::dropIfExists('course_tests');
        Schema::dropIfExists('study_set_vocabulary_word');
        Schema::dropIfExists('vocabulary_words');
    }
};
