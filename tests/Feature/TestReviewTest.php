<?php

use App\Models\Card;
use App\Models\Course;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\User;
use App\Models\VocabularyWord;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Take a test on a set with three cards: a typed answer that the grader accepted, a missed
 * multiple choice question, and a true/false question that was skipped.
 */
function takeReviewedTest(User $user): array
{
    $studySet = StudySet::factory()->for($user)->create();
    [$apollo, $stola, $medusa] = collect(['Apollo' => 'God of the sun', 'Stola' => 'A dress', 'Medusa' => 'A gorgon'])
        ->map(fn (string $definition, string $term) => $studySet->cards()->create(['term' => $term, 'definition' => $definition, 'position' => 0]))
        ->values()->all();

    $response = test()->actingAs($user)->post(route('sets.test-attempts.store', $studySet), [
        'answers' => [
            ['item' => 'c'.$apollo->id, 'kind' => 'written', 'correct' => true, 'side' => 'term', 'answer' => 'apolo', 'accepted' => true],
            ['item' => 'c'.$stola->id, 'kind' => 'multiple_choice', 'correct' => false, 'side' => 'definition', 'answer' => 'A gorgon', 'options' => ['A dress', 'A gorgon', 'God of the sun']],
            ['item' => 'c'.$medusa->id, 'kind' => 'true_false', 'correct' => false, 'side' => 'term', 'answer' => null, 'shown' => 'Stola'],
        ],
    ]);

    return [$studySet, $response, $apollo, $stola, $medusa];
}

test('finishing a test opens its review, with each answer kept in order', function () {
    $user = User::factory()->create();
    [$studySet, $response] = takeReviewedTest($user);
    $attempt = TestAttempt::sole();

    $response->assertRedirect(route('test-attempts.show', $attempt));

    $this->get(route('test-attempts.show', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('study/Review')
            ->where('detailed', true)
            ->where('attempt.correct_count', 1)
            ->has('questions', 3)
            ->where('questions.0', fn ($question) => $question['number'] === 1
                && $question['prompt'] === 'God of the sun'
                && $question['correct_answer'] === 'Apollo'
                && $question['given_answer'] === 'apolo'
                && $question['accepted_by_grader'] === true
                && $question['options'] === null)
            ->where('questions.1', fn ($question) => $question['prompt'] === 'Stola'
                && $question['correct_answer'] === 'A dress'
                && $question['given_answer'] === 'A gorgon'
                && $question['options'] === ['A dress', 'A gorgon', 'God of the sun'])
            ->where('questions.2', fn ($question) => $question['kind'] === 'true_false'
                && $question['shown_answer'] === 'Stola'
                && $question['given_answer'] === null
                && $question['correct'] === false));
});

test('the review links missed terms for a retest, while they are still in the deck', function () {
    $user = User::factory()->create();
    [$studySet, , , $stola, $medusa] = takeReviewedTest($user);
    $attempt = TestAttempt::sole();

    $medusa->delete();

    $this->get(route('test-attempts.show', $attempt))
        ->assertInertia(fn (Assert $page) => $page
            ->where('questions.1.item', 'c'.$stola->id)
            ->where('questions.2.item', null));

    // The retest link narrows the test to those terms. Unknown keys are ignored.
    $this->get(route('sets.test', $studySet).'?items=c'.$stola->id.',c999999,x')
        ->assertInertia(fn (Assert $page) => $page
            ->component('study/Test')
            ->where('focus', ['c'.$stola->id]));
});

test('a test taken before answers were saved still opens', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->has(Card::factory()->count(2))->create();
    $attempt = TestAttempt::factory()->for($studySet, 'testable')->for($user)->create(['correct_count' => 1, 'question_count' => 1]);
    $attempt->answers()->create(['term' => 'Apollo', 'definition' => 'God of the sun', 'question_kind' => 'written', 'correct' => true]);

    $this->actingAs($user)->get(route('test-attempts.show', $attempt))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('detailed', false)
            ->where('questions.0.prompt', null)
            ->where('questions.0.term', 'Apollo'));
});

test('vocabulary and course test attempts open with their own trail', function () {
    $course = Course::factory()->create();
    VocabularyWord::factory()->for($course)->count(2)->create();
    $word = $course->vocabularyWords()->first();

    $this->actingAs($course->user)->post(route('vocabulary.test-attempts.store', $course), [
        'answers' => [['item' => 'v'.$word->id, 'kind' => 'written', 'correct' => false, 'side' => 'definition', 'answer' => 'no idea']],
    ])->assertRedirect(route('test-attempts.show', TestAttempt::sole()));

    $this->get(route('test-attempts.show', TestAttempt::sole()))
        ->assertInertia(fn (Assert $page) => $page
            ->where('deck.kind', 'vocabulary')
            ->where('questions.0.correct_answer', $word->definition));
});

test('users cannot review another user\'s test', function () {
    $user = User::factory()->create();
    takeReviewedTest($user);

    $this->actingAs(User::factory()->create())
        ->get(route('test-attempts.show', TestAttempt::sole()))
        ->assertForbidden();
});
