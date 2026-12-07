<?php

use App\Models\Course;
use App\Models\StarredTerm;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use App\Support\DeckItem;
use Inertia\Testing\AssertableInertia as Assert;

test('a student can star and unstar their own terms', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $word = VocabularyWord::factory()->for(Course::factory()->for($user))->create();

    $this->actingAs($user);

    $this->postJson(route('stars.store'), ['items' => ['c'.$card->id, 'v'.$word->id], 'starred' => true])->assertOk();
    $this->postJson(route('stars.store'), ['items' => ['c'.$card->id], 'starred' => true])->assertOk();
    expect(StarredTerm::count())->toBe(2);

    $this->postJson(route('stars.store'), ['items' => ['c'.$card->id], 'starred' => false])->assertOk();
    expect(StarredTerm::sole()->vocabulary_word_id)->toBe($word->id);
});

test('a student cannot star terms that belong to someone else', function () {
    $studySet = StudySet::factory()->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);

    $this->actingAs(User::factory()->create())
        ->postJson(route('stars.store'), ['items' => ['c'.$card->id], 'starred' => true])
        ->assertNotFound();

    expect(StarredTerm::count())->toBe(0);
});

test('stars show on the set, vocabulary, and study pages, and belong to each student', function () {
    $course = Course::factory()->create();
    $word = VocabularyWord::factory()->for($course)->create();
    $studySet = StudySet::factory()->for($course->user)->create(['course_id' => $course->id]);
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $studySet->cards()->create(['term' => 'Stola', 'definition' => 'Dress', 'position' => 2]);
    $studySet->vocabularyWords()->attach($word);

    $this->actingAs($course->user)
        ->postJson(route('stars.store'), ['items' => ['c'.$card->id, 'v'.$word->id], 'starred' => true]);

    $this->get(route('sets.show', $studySet))->assertInertia(fn (Assert $page) => $page
        ->where('cards.0.starred', true)
        ->where('cards.1.starred', false)
        ->where('vocabulary.0.starred', true));

    $this->get(route('vocabulary.index', $course))->assertInertia(fn (Assert $page) => $page
        ->where('words.0.starred', true));

    $this->get(route('sets.test', $studySet))->assertInertia(fn (Assert $page) => $page
        ->where('cards', fn ($cards) => collect($cards)->where('starred', true)->pluck('id')->sort()->values()->all() === collect(['c'.$card->id, 'v'.$word->id])->sort()->values()->all()));

    // Editing the set keeps the star on a card whose term stays.
    $studySet->replaceCards([['term' => 'Stola', 'definition' => 'Dress'], ['term' => 'Apollo', 'definition' => 'God of the sun']]);
    expect(StarredTerm::where('card_id', $card->id)->exists())->toBeTrue();

    // Another student sees no stars, even on a copy of the same course.
    expect(StarredTerm::keysFor(User::factory()->create(), [DeckItem::fromCard($card)]))->toBe([]);
});
