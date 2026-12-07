<?php

use App\Models\Card;
use App\Models\Course;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\Unit;
use App\Models\User;
use App\Models\VocabularyWord;
use Inertia\Testing\AssertableInertia as Assert;

function vocabCourse(?User $user = null): Course
{
    return Course::factory()->for($user ?? User::factory())->create();
}

test('words can be added one at a time or many at once, in a unit', function () {
    $course = vocabCourse();
    $unit = Unit::factory()->for($course)->create();
    $this->actingAs($course->user);

    $this->post(route('vocabulary.store', $course), [
        'unit_id' => $unit->id,
        'words' => [['term' => ' amicus ', 'definition' => 'friend']],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $this->post(route('vocabulary.store', $course), [
        'words' => [['term' => 'aqua', 'definition' => 'water'], ['term' => 'terra', 'definition' => 'land']],
    ])->assertSessionHasNoErrors();

    expect($course->vocabularyWords()->pluck('term')->all())->toBe(['amicus', 'aqua', 'terra'])
        ->and(VocabularyWord::firstWhere('term', 'amicus')->unit_id)->toBe($unit->id)
        ->and(VocabularyWord::firstWhere('term', 'aqua')->unit_id)->toBeNull();
});

test('a word cannot go in a unit from another course', function () {
    $course = vocabCourse();

    $this->actingAs($course->user)
        ->post(route('vocabulary.store', $course), [
            'unit_id' => Unit::factory()->create()->id,
            'words' => [['term' => 'amicus', 'definition' => 'friend']],
        ])
        ->assertSessionHasErrors('unit_id');

    expect(VocabularyWord::count())->toBe(0);
});

test('a word can be edited, moved to a unit, and deleted', function () {
    $course = vocabCourse();
    $unit = Unit::factory()->for($course)->create();
    $word = VocabularyWord::factory()->for($course)->create(['term' => 'amicus']);
    $set = StudySet::factory()->for($course->user)->create(['course_id' => $course->id]);
    $set->vocabularyWords()->attach($word);
    $this->actingAs($course->user);

    $this->patch(route('vocabulary.update', $word), ['term' => 'amica', 'definition' => 'friend (female)', 'unit_id' => $unit->id])
        ->assertSessionHasNoErrors();
    expect($word->fresh()->only(['term', 'unit_id']))->toBe(['term' => 'amica', 'unit_id' => $unit->id]);

    $this->delete(route('vocabulary.destroy', $word));
    expect(VocabularyWord::count())->toBe(0)
        ->and($set->vocabularyWords()->count())->toBe(0);
});

test('the vocabulary page lists the words with how many sets use them', function () {
    $course = vocabCourse();
    $word = VocabularyWord::factory()->for($course)->create(['term' => 'amicus']);
    StudySet::factory()->for($course->user)->create(['course_id' => $course->id])->vocabularyWords()->attach($word);

    $this->actingAs($course->user)
        ->get(route('vocabulary.index', $course))
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/Vocabulary')
            ->where('words.0.term', 'amicus')
            ->where('words.0.sets_count', 1)
        );
});

test('vocabulary has its own flashcards, test, and results', function () {
    $course = vocabCourse();
    $words = VocabularyWord::factory()->for($course)->count(3)->create();
    $this->actingAs($course->user);

    $this->get(route('vocabulary.flashcards', $course))
        ->assertInertia(fn (Assert $page) => $page->component('study/Flashcards')->has('cards', 3)->where('deck.kind', 'vocabulary'));

    $this->get(route('vocabulary.test', $course))
        ->assertInertia(fn (Assert $page) => $page->component('study/Test')->where('cards.0.id', 'v'.$words[0]->id));

    $this->post(route('vocabulary.test-attempts.store', $course), [
        'answers' => $words->map(fn ($word, $i) => ['item' => 'v'.$word->id, 'kind' => 'written', 'correct' => $i > 0])->all(),
    ])->assertRedirect();

    $attempt = $course->testAttempts()->sole();
    expect($attempt->correct_count)->toBe(2)
        ->and($attempt->answers()->where('correct', false)->sole()->vocabulary_word_id)->toBe($words[0]->id);

    $this->get(route('vocabulary.results', $course))
        ->assertInertia(fn (Assert $page) => $page->component('study/Results')->where('stats.tests_taken', 1));
});

test('a vocabulary test needs at least two words', function () {
    $course = vocabCourse();
    VocabularyWord::factory()->for($course)->create();

    $this->actingAs($course->user)
        ->get(route('vocabulary.test', $course))
        ->assertRedirect(route('vocabulary.index', $course));
});

test('a set can include vocabulary from its course, and its study pages use it', function () {
    $course = vocabCourse();
    $user = $course->user;
    [$amicus, $aqua] = VocabularyWord::factory()->for($course)->count(2)->create();

    $this->actingAs($user)->post(route('sets.store'), [
        'title' => 'Chapter 1',
        'course_id' => $course->id,
        'vocabulary_word_ids' => [$amicus->id, $aqua->id],
        'cards' => [['term' => 'Stola', 'definition' => 'A dress']],
    ])->assertSessionHasNoErrors();

    $set = StudySet::sole();
    expect($set->vocabularyWords()->pluck('vocabulary_words.id')->all())->toBe([$amicus->id, $aqua->id]);

    $this->get(route('sets.test', $set))
        ->assertInertia(fn (Assert $page) => $page
            ->component('study/Test')
            ->has('cards', 3)
            ->where('cards.1.id', 'v'.$amicus->id)
        );

    $this->get(route('sets.show', $set))
        ->assertInertia(fn (Assert $page) => $page->has('vocabulary', 2));
});

test('a set can be all vocabulary, but needs two terms in all', function () {
    $course = vocabCourse();
    [$amicus, $aqua] = VocabularyWord::factory()->for($course)->count(2)->create();
    $this->actingAs($course->user);

    $this->post(route('sets.store'), ['title' => 'Too small', 'course_id' => $course->id, 'vocabulary_word_ids' => [$amicus->id], 'cards' => []])
        ->assertSessionHasErrors('cards');

    $this->post(route('sets.store'), ['title' => 'Words only', 'course_id' => $course->id, 'vocabulary_word_ids' => [$amicus->id, $aqua->id], 'cards' => []])
        ->assertSessionHasNoErrors();

    expect(StudySet::sole()->title)->toBe('Words only');
});

test('a set cannot include vocabulary from another course', function () {
    $course = vocabCourse();
    $otherWord = VocabularyWord::factory()->for(Course::factory()->for($course->user))->create();

    $this->actingAs($course->user)
        ->post(route('sets.store'), [
            'title' => 'A',
            'course_id' => $course->id,
            'vocabulary_word_ids' => [$otherWord->id],
            'cards' => [['term' => 'a', 'definition' => 'b'], ['term' => 'c', 'definition' => 'd']],
        ])
        ->assertSessionHasErrors('vocabulary_word_ids.0');
});

test('users cannot see or change another user\'s vocabulary', function () {
    $course = vocabCourse();
    $word = VocabularyWord::factory()->for($course)->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('vocabulary.index', $course))->assertForbidden();
    $this->get(route('vocabulary.flashcards', $course))->assertForbidden();
    $this->post(route('vocabulary.store', $course), ['words' => [['term' => 'a', 'definition' => 'b']]])->assertForbidden();
    $this->patch(route('vocabulary.update', $word), ['term' => 'x', 'definition' => 'y'])->assertForbidden();
    $this->delete(route('vocabulary.destroy', $word))->assertForbidden();

    expect($word->fresh()->term)->not->toBe('x');
});

test('deleting a set keeps the words but removes its test history', function () {
    $course = vocabCourse();
    $word = VocabularyWord::factory()->for($course)->create();
    $set = StudySet::factory()->for($course->user)->has(Card::factory()->count(2))->create(['course_id' => $course->id]);
    $set->vocabularyWords()->attach($word);
    $set->testAttempts()->make(['correct_count' => 1, 'question_count' => 2])->user()->associate($course->user)->save();

    $this->actingAs($course->user)->delete(route('sets.destroy', $set));

    expect($word->fresh())->not->toBeNull()
        ->and(TestAttempt::count())->toBe(0);
});

test('words can have an optional date and memo', function () {
    $course = vocabCourse();
    $this->actingAs($course->user);

    $this->post(route('vocabulary.store', $course), [
        'date' => '2026-12-01',
        'words' => [
            ['term' => 'amicus', 'definition' => 'friend', 'memo' => 'Think "amicable."'],
            ['term' => 'aqua', 'definition' => 'water'],
        ],
    ])->assertSessionHasNoErrors();

    $amicus = VocabularyWord::firstWhere('term', 'amicus');
    expect($amicus->date->toDateString())->toBe('2026-12-01')
        ->and($amicus->memo)->toBe('Think "amicable."')
        ->and(VocabularyWord::firstWhere('term', 'aqua')->memo)->toBeNull();

    $this->patch(route('vocabulary.update', $amicus), ['term' => 'amicus', 'definition' => 'friend', 'date' => null, 'memo' => ''])
        ->assertSessionHasNoErrors();
    expect($amicus->fresh()->date)->toBeNull()->and($amicus->fresh()->memo)->toBeNull();

    $this->patch(route('vocabulary.update', $amicus), ['term' => 'amicus', 'definition' => 'friend', 'date' => 'not a date'])
        ->assertSessionHasErrors('date');

    $this->get(route('vocabulary.index', $course))
        ->assertInertia(fn (Assert $page) => $page->where('words.1.date', '2026-12-01')->where('words.0.memo', null));
});

test('deleting a unit keeps its vocabulary words in the course', function () {
    $course = vocabCourse();
    $unit = Unit::factory()->for($course)->create();
    $word = VocabularyWord::factory()->for($course)->create(['unit_id' => $unit->id]);

    $this->actingAs($course->user)->delete(route('units.destroy', $unit))->assertRedirect();

    expect($word->fresh())->not->toBeNull()
        ->and($word->fresh()->unit_id)->toBeNull()
        ->and($word->fresh()->course_id)->toBe($course->id);
});
