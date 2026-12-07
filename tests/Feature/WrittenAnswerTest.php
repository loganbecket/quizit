<?php

use App\Ai\Agents\WrittenAnswerGrader;
use App\Models\Card;
use App\Models\StudySet;
use App\Models\User;

function setWithCards(User $user): StudySet
{
    $studySet = StudySet::factory()->for($user)->create();
    $studySet->cards()->createMany([
        ['term' => 'Apollo', 'definition' => 'God of the sun', 'position' => 0],
        ['term' => 'Stola', 'definition' => 'A dress for women', 'position' => 1],
    ]);

    return $studySet;
}

test('typed answers are graded by the local model against the set\'s answer key', function () {
    WrittenAnswerGrader::fake([['correct' => [true, false]]]);
    $user = User::factory()->create();
    $studySet = setWithCards($user);
    [$apollo, $stola] = $studySet->cards()->orderBy('position')->get()->all();

    $this->actingAs($user)
        ->postJson(route('sets.written-answers.grade', $studySet), [
            'answer_side' => 'term',
            'answers' => [
                ['item' => 'c'.$apollo->id, 'answer' => 'apolo'],
                ['item' => 'c'.$stola->id, 'answer' => 'tunica'],
            ],
        ])
        ->assertOk()
        ->assertExactJson(['graded' => true, 'results' => [true, false]]);

    WrittenAnswerGrader::assertPrompted(function ($prompt) {
        $items = json_decode($prompt->prompt, true);

        return $items[0]['question'] === 'God of the sun'
            && $items[0]['answer_key'] === 'Apollo'
            && $items[0]['student_answer'] === 'apolo'
            && $items[1]['answer_key'] === 'Stola';
    });
});

test('grading with definitions as answers uses the definitions as the answer key', function () {
    WrittenAnswerGrader::fake([['correct' => [true]]]);
    $user = User::factory()->create();
    $studySet = setWithCards($user);

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'definition',
        'answers' => [['item' => 'c'.$studySet->cards()->first()->id, 'answer' => 'the sun god']],
    ])->assertOk();

    WrittenAnswerGrader::assertPrompted(fn ($prompt) => json_decode($prompt->prompt, true)[0]['answer_key'] === 'God of the sun');
});

test('each answer can ask for a different side, as a "both" test does', function () {
    WrittenAnswerGrader::fake([['correct' => [true, true]]]);
    $user = User::factory()->create();
    $studySet = setWithCards($user);
    [$apollo, $stola] = $studySet->cards()->orderBy('position')->get()->all();

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answers' => [
            ['item' => 'c'.$apollo->id, 'side' => 'term', 'answer' => 'apolo'],
            ['item' => 'c'.$stola->id, 'side' => 'definition', 'answer' => 'a womans dress'],
        ],
    ])->assertOk()->assertExactJson(['graded' => true, 'results' => [true, true]]);

    WrittenAnswerGrader::assertPrompted(function ($prompt) {
        $items = json_decode($prompt->prompt, true);

        return [$items[0]['question'], $items[0]['answer_key']] === ['God of the sun', 'Apollo']
            && [$items[1]['question'], $items[1]['answer_key']] === ['Stola', 'A dress for women'];
    });
});

test('an answer needs a side', function () {
    WrittenAnswerGrader::fake();
    $user = User::factory()->create();
    $studySet = setWithCards($user);

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answers' => [['item' => 'c'.$studySet->cards()->first()->id, 'answer' => 'apolo']],
    ])->assertJsonValidationErrors('answers.0.side');

    WrittenAnswerGrader::assertNeverPrompted();
});

test('a reply with the wrong number of results falls back to exact matching', function () {
    WrittenAnswerGrader::fake([['correct' => [true]]]);
    $user = User::factory()->create();
    $studySet = setWithCards($user);

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'term',
        'answers' => $studySet->cards->map(fn (Card $card) => ['item' => 'c'.$card->id, 'answer' => 'x'])->all(),
    ])->assertExactJson(['graded' => false]);
});

test('a model error falls back to exact matching', function () {
    WrittenAnswerGrader::fake(fn () => throw new RuntimeException('Ollama is down'));
    $user = User::factory()->create();
    $studySet = setWithCards($user);

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'term',
        'answers' => [['item' => 'c'.$studySet->cards()->first()->id, 'answer' => 'x']],
    ])->assertExactJson(['graded' => false]);
});

test('the grader is skipped when it is turned off', function () {
    config(['services.answer_grader.enabled' => false]);
    WrittenAnswerGrader::fake();
    $user = User::factory()->create();
    $studySet = setWithCards($user);

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'term',
        'answers' => [['item' => 'c'.$studySet->cards()->first()->id, 'answer' => 'x']],
    ])->assertExactJson(['graded' => false]);

    WrittenAnswerGrader::assertNeverPrompted();
});

test('answers must belong to the set', function () {
    WrittenAnswerGrader::fake();
    $user = User::factory()->create();
    $studySet = setWithCards($user);
    $otherCard = setWithCards(User::factory()->create())->cards()->first();

    $this->actingAs($user)->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'term',
        'answers' => [['item' => 'c'.$otherCard->id, 'answer' => 'x']],
    ])->assertUnprocessable();

    WrittenAnswerGrader::assertNeverPrompted();
});

test('users cannot grade answers on another user\'s set', function () {
    WrittenAnswerGrader::fake();
    $studySet = setWithCards(User::factory()->create());

    $this->actingAs(User::factory()->create())->postJson(route('sets.written-answers.grade', $studySet), [
        'answer_side' => 'term',
        'answers' => [['item' => 'c'.$studySet->cards()->first()->id, 'answer' => 'x']],
    ])->assertForbidden();

    WrittenAnswerGrader::assertNeverPrompted();
});
