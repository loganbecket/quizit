<?php

use App\Models\Course;
use App\Models\StudyEvent;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use App\Support\DeckItem;
use App\Support\StudyProgress;
use App\Support\TermKnowledge;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Score a run of events, oldest first. Each is [source, kind, correct].
 *
 * @param  list<array{string, string|null, bool}>  $events
 */
function knowledgeOf(array $events): array
{
    return TermKnowledge::fromEvents(array_map(fn (array $event) => new StudyEvent([
        'source' => $event[0],
        'question_kind' => $event[1],
        'correct' => $event[2],
    ]), $events));
}

test('a term with no events is new', function () {
    expect(knowledgeOf([]))->toBe(['score' => 0.5, 'level' => 'new', 'evidence' => 0.0]);
});

test('a lucky guess after a miss does not make a term familiar', function () {
    $missThenGuess = knowledgeOf([['test', 'written', false], ['test', 'true_false', true]]);
    $missThenTyped = knowledgeOf([['test', 'written', false], ['test', 'written', true]]);

    expect($missThenGuess['level'])->toBe('learning')
        ->and($missThenGuess['score'])->toBeLessThan($missThenTyped['score']);
});

test('a term becomes known only after several right answers', function () {
    $once = knowledgeOf([['test', 'written', true]]);
    $twice = knowledgeOf([['test', 'written', true], ['learn', 'written', true]]);
    $thrice = knowledgeOf([['test', 'written', true], ['learn', 'written', true], ['test', 'written', true]]);

    expect($once['level'])->toBe('familiar')
        ->and($twice['level'])->toBe('familiar')
        ->and($thrice['level'])->toBe('known');
});

test('claiming to know a term does not outweigh missing it on a test', function () {
    $claims = [['flashcards', null, true], ['flashcards', null, true], ['flashcards', null, true]];

    expect(knowledgeOf($claims)['level'])->toBe('familiar')
        ->and(knowledgeOf([...$claims, ['test', 'multiple_choice', false]])['level'])->toBe('learning');
});

test('a known term slips after misses, but one miss is not the end of it', function () {
    $known = array_fill(0, 5, ['test', 'written', true]);

    expect(knowledgeOf($known)['level'])->toBe('known')
        ->and(knowledgeOf([...$known, ['test', 'written', false]])['level'])->toBe('familiar')
        ->and(knowledgeOf([...$known, ['test', 'written', false], ['test', 'written', false]])['level'])->toBe('learning');
});

test('finishing a test records an event for each answer', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $studySet->cards()->create(['term' => 'Stola', 'definition' => 'Dress', 'position' => 2]);

    $this->actingAs($user)->post(route('sets.test-attempts.store', $studySet), [
        'answers' => [['item' => 'c'.$card->id, 'kind' => 'matching', 'correct' => false]],
    ]);

    expect(StudyEvent::sole()->only(['user_id', 'card_id', 'source', 'question_kind', 'correct']))->toBe([
        'user_id' => $user->id,
        'card_id' => $card->id,
        'source' => 'test',
        'question_kind' => 'matching',
        'correct' => false,
    ]);
});

test('knowledge belongs to each student', function () {
    $course = Course::factory()->create();
    $word = VocabularyWord::factory()->for($course)->create();
    StudyEvent::record($course->user, DeckItem::fromWord($word), 'test', 'written', false);

    expect(TermKnowledge::forItems($course->user, [DeckItem::fromWord($word)])['v'.$word->id]['level'])->toBe('learning')
        ->and(TermKnowledge::forItems(User::factory()->create(), [DeckItem::fromWord($word)])['v'.$word->id]['level'])->toBe('new');
});

test('the vocabulary, set, and study pages show how well each term is known', function () {
    $course = Course::factory()->create();
    $word = VocabularyWord::factory()->for($course)->create();
    VocabularyWord::factory()->for($course)->create();
    $studySet = StudySet::factory()->for($course->user)->create(['course_id' => $course->id]);
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $studySet->vocabularyWords()->attach($word);
    StudyEvent::record($course->user, DeckItem::fromWord($word), 'test', 'written', false);

    $this->actingAs($course->user);

    $this->get(route('vocabulary.index', $course))->assertInertia(fn (Assert $page) => $page
        ->where('words', fn ($words) => collect($words)->firstWhere('id', $word->id)['level'] === 'learning'));

    $this->get(route('sets.show', $studySet))->assertInertia(fn (Assert $page) => $page
        ->where('cards.0.level', 'new')
        ->where('vocabulary.0.level', 'learning'));

    $this->get(route('sets.flashcards', $studySet))->assertInertia(fn (Assert $page) => $page
        ->where('cards', fn ($cards) => collect($cards)->firstWhere('id', 'v'.$word->id)['knowledge']['level'] === 'learning'
            && collect($cards)->firstWhere('id', 'c'.$card->id)['knowledge']['score'] === 0.5));
});

test('setting a level by hand starts the term over there, and later answers still count', function () {
    $setTo = fn (string $level) => new StudyEvent(['source' => 'manual', 'level' => $level, 'correct' => in_array($level, ['familiar', 'known'], true)]);
    $answer = fn (bool $correct) => new StudyEvent(['source' => 'test', 'question_kind' => 'written', 'correct' => $correct]);
    $misses = [$answer(false), $answer(false), $answer(false)];

    foreach (['new', 'learning', 'familiar', 'known'] as $level) {
        expect(TermKnowledge::fromEvents([...$misses, $setTo($level)])['level'])->toBe($level);
    }

    expect(TermKnowledge::fromEvents([$setTo('known'), $answer(false)])['level'])->toBe('familiar')
        ->and(TermKnowledge::fromEvents([$setTo('learning'), $answer(true), $answer(true)])['level'])->toBe('familiar');
});

test('a student can set the level of their own terms, but not of others', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    StudyEvent::record($user, DeckItem::fromCard($card), 'flashcards', null, false);

    $this->actingAs($user)
        ->postJson(route('study-events.level'), ['item' => 'c'.$card->id, 'level' => 'known'])
        ->assertOk()
        ->assertJsonPath('knowledge.level', 'known');

    $this->get(route('sets.show', $studySet))->assertInertia(fn (Assert $page) => $page->where('cards.0.level', 'known'));
    expect(StudyProgress::studyHours($user))->toHaveCount(1);

    $this->postJson(route('study-events.level'), ['item' => 'c'.$card->id, 'level' => 'mastered'])
        ->assertJsonValidationErrors('level');

    $this->actingAs(User::factory()->create())
        ->postJson(route('study-events.level'), ['item' => 'c'.$card->id, 'level' => 'new'])
        ->assertNotFound();
});
