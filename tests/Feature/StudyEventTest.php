<?php

use App\Models\Course;
use App\Models\StudyEvent;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;

test('flashcard sorts are recorded and return the new knowledge', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $course = Course::factory()->for($user)->create();
    $word = VocabularyWord::factory()->for($course)->create();

    $this->actingAs($user)
        ->postJson(route('study-events.store'), ['events' => [
            ['item' => 'c'.$card->id, 'source' => 'flashcards', 'correct' => true],
            ['item' => 'v'.$word->id, 'source' => 'flashcards', 'correct' => false],
        ]])
        ->assertOk()
        ->assertJsonPath('knowledge.c'.$card->id.'.level', 'familiar')
        ->assertJsonPath('knowledge.v'.$word->id.'.level', 'learning');

    expect(StudyEvent::query()->orderBy('id')->get(['card_id', 'vocabulary_word_id', 'source', 'correct'])->toArray())->toBe([
        ['card_id' => $card->id, 'vocabulary_word_id' => null, 'source' => 'flashcards', 'correct' => true],
        ['card_id' => null, 'vocabulary_word_id' => $word->id, 'source' => 'flashcards', 'correct' => false],
    ]);
});

test('a student cannot record events on terms that belong to someone else', function () {
    $studySet = StudySet::factory()->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $word = VocabularyWord::factory()->create();

    $this->actingAs(User::factory()->create());

    foreach (['c'.$card->id, 'v'.$word->id] as $item) {
        $this->postJson(route('study-events.store'), ['events' => [
            ['item' => $item, 'source' => 'flashcards', 'correct' => true],
        ]])->assertNotFound();
    }

    expect(StudyEvent::count())->toBe(0);
});

test('tests cannot be recorded here, and items must be deck keys', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);

    $this->actingAs($user)
        ->postJson(route('study-events.store'), ['events' => [
            ['item' => 'c'.$card->id, 'source' => 'test', 'correct' => true],
            ['item' => 'x1', 'source' => 'learn', 'correct' => true],
        ]])
        ->assertJsonValidationErrors(['events.0.source', 'events.1.item']);
});
