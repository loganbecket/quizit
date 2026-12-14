<?php

use App\Models\StarredTerm;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

function setWithTerms(User $user, array $terms): StudySet
{
    $studySet = StudySet::factory()->for($user)->create();

    foreach ($terms as $position => $term) {
        $studySet->cards()->create(['term' => $term, 'definition' => "Meaning of {$term}", 'position' => $position + 1]);
    }

    return $studySet;
}

/**
 * @param  array<string, bool>  $results  term => correct
 */
function recordTest(StudySet $studySet, array $results, string $kind = 'multiple_choice'): TestResponse
{
    $cards = $studySet->cards()->get()->keyBy('term');

    return test()->post(route('sets.test-attempts.store', $studySet), [
        'answers' => collect($results)->map(fn (bool $correct, string $term) => [
            'item' => 'c'.$cards[$term]->id,
            'kind' => $kind,
            'correct' => $correct,
        ])->values()->all(),
    ]);
}

test('finishing a test records the score and each answer', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola', 'Medusa']);

    $this->actingAs($user);
    recordTest($studySet, ['Apollo' => true, 'Stola' => false, 'Medusa' => true], 'written')->assertRedirect();

    $testAttempt = $studySet->testAttempts()->sole();
    expect($testAttempt->user_id)->toBe($user->id)
        ->and($testAttempt->correct_count)->toBe(2)
        ->and($testAttempt->question_count)->toBe(3)
        ->and($testAttempt->answers()->where('correct', false)->sole()->only(['term', 'definition', 'question_kind']))
        ->toBe(['term' => 'Stola', 'definition' => 'Meaning of Stola', 'question_kind' => 'written']);
});

test('answer history survives editing the set', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola']);
    $apolloId = $studySet->cards()->where('term', 'Apollo')->value('id');

    $this->actingAs($user);
    recordTest($studySet, ['Apollo' => false, 'Stola' => true]);

    // A card whose term stays keeps its row and its history; a removed card loses the link.
    $studySet->replaceCards([['term' => 'apollo ', 'definition' => 'Sun god'], ['term' => 'Medusa', 'definition' => 'Gorgon']]);

    $apollo = TestAttempt::sole()->answers()->where('term', 'Apollo')->sole();
    $stola = TestAttempt::sole()->answers()->where('term', 'Stola')->sole();
    expect($apollo->card_id)->toBe($apolloId)
        ->and($apollo->correct)->toBeFalse()
        ->and($stola->card_id)->toBeNull()
        ->and($studySet->cards()->orderBy('position')->get(['term', 'definition', 'position'])->toArray())->toBe([
            ['term' => 'apollo ', 'definition' => 'Sun god', 'position' => 1],
            ['term' => 'Medusa', 'definition' => 'Gorgon', 'position' => 2],
        ]);
});

test('a test needs valid answers', function (array $answers) {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola']);

    $this->actingAs($user)
        ->post(route('sets.test-attempts.store', $studySet), ['answers' => $answers])
        ->assertSessionHasErrors();

    expect($studySet->testAttempts()->count())->toBe(0);
})->with([
    'no answers' => [[]],
    'unknown kind' => [[['item' => 'c1', 'kind' => 'essay', 'correct' => true]]],
    'missing result' => [[['item' => 'c1', 'kind' => 'written']]],
]);

test('answers must belong to the set', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo']);
    $otherCard = setWithTerms(User::factory()->create(), ['Zeus'])->cards()->first();

    $this->actingAs($user)
        ->post(route('sets.test-attempts.store', $studySet), [
            'answers' => [['item' => 'c'.$otherCard->id, 'kind' => 'written', 'correct' => true]],
        ])
        ->assertUnprocessable();

    expect(TestAttempt::count())->toBe(0);
});

test('users cannot record scores on another user\'s set', function () {
    $studySet = setWithTerms(User::factory()->create(), ['Apollo']);

    $this->actingAs(User::factory()->create());
    recordTest($studySet, ['Apollo' => true])->assertForbidden();

    expect(TestAttempt::count())->toBe(0);
});

test('the results page summarizes scores, question types, and missed cards', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola', 'Medusa', 'Icarus']);

    $this->actingAs($user);
    recordTest($studySet, ['Apollo' => false, 'Stola' => false, 'Medusa' => true, 'Icarus' => true]);
    $this->travel(1)->day();
    recordTest($studySet, ['Apollo' => false, 'Stola' => true, 'Medusa' => true, 'Icarus' => true], 'written');

    $this->get(route('sets.results', $studySet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('study/Results')
            ->has('attempts', 2)
            ->where('attempts.0.correct_count', 2)
            ->where('attempts.1.correct_count', 3)
            ->where('attempts.1.kinds', ['written'])
            ->where('stats', ['tests_taken' => 2, 'latest' => 75, 'best' => 75, 'average' => 63])
            ->where('byKind', [
                ['kind' => 'multiple_choice', 'correct' => 2, 'total' => 4],
                ['kind' => 'written', 'correct' => 3, 'total' => 4],
            ])
            ->has('cardsToReview', 2)
            ->where('cardsToReview.0.term', 'Apollo')
            ->where('cardsToReview.0.missed', 2)
            ->where('cardsToReview.0.asked', 2)
            ->where('cardsToReview.1.term', 'Stola')
            ->where('cardsToReview.1.last_correct', true)
        );
});

test('the results page works before any test is taken', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo']);

    $this->actingAs($user)
        ->get(route('sets.results', $studySet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('attempts', 0)
            ->where('stats', ['tests_taken' => 0, 'latest' => null, 'best' => null, 'average' => null])
            ->has('cardsToReview', 0)
        );
});

test('the set page shows the test count and last score', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola']);

    $this->actingAs($user);
    recordTest($studySet, ['Apollo' => true, 'Stola' => false]);

    $this->get(route('sets.show', $studySet))
        ->assertInertia(fn (Assert $page) => $page
            ->where('testCount', 1)
            ->where('lastScore.correct_count', 1)
        );
});

test('an "I don\'t know" answer counts as wrong and stars the term', function () {
    $user = User::factory()->create();
    $studySet = setWithTerms($user, ['Apollo', 'Stola']);
    $cards = $studySet->cards()->get()->keyBy('term');

    $this->actingAs($user);
    $this->post(route('sets.test-attempts.store', $studySet), [
        'answers' => [
            // Even an answer that claims to be right counts as wrong when the student didn't know it.
            ['item' => 'c'.$cards['Apollo']->id, 'kind' => 'written', 'correct' => true, 'side' => 'term', 'answer' => 'Apollo', 'dont_know' => true],
            ['item' => 'c'.$cards['Stola']->id, 'kind' => 'written', 'correct' => true, 'side' => 'term', 'answer' => 'Stola'],
        ],
    ])->assertRedirect();

    $testAttempt = $studySet->testAttempts()->sole();
    $apollo = $testAttempt->answers()->where('term', 'Apollo')->sole();

    expect($testAttempt->correct_count)->toBe(1)
        ->and($apollo->correct)->toBeFalse()
        ->and($apollo->dont_know)->toBeTrue()
        ->and($apollo->given_answer)->toBeNull()
        ->and(StarredTerm::where('user_id', $user->id)->pluck('card_id')->all())->toBe([$cards['Apollo']->id]);

    $this->get(route('test-attempts.show', $testAttempt))
        ->assertInertia(fn (Assert $page) => $page
            ->where('questions.0.dont_know', true)
            ->where('questions.1.dont_know', false));
});
