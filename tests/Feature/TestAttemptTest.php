<?php

use App\Models\StudySet;
use App\Models\User;

test('finishing a test records the score', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('sets.test-attempts.store', $studySet), [
            'question_count' => 10,
            'correct_count' => 8,
        ])
        ->assertRedirect();

    $testAttempt = $studySet->testAttempts()->sole();
    expect($testAttempt->user_id)->toBe($user->id)
        ->and($testAttempt->correct_count)->toBe(8)
        ->and($testAttempt->question_count)->toBe(10);
});

test('a test can be taken more than once', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();

    foreach ([5, 9] as $correctCount) {
        $this->actingAs($user)->post(route('sets.test-attempts.store', $studySet), [
            'question_count' => 10,
            'correct_count' => $correctCount,
        ]);
    }

    expect($studySet->testAttempts()->pluck('correct_count')->all())->toBe([9, 5]);
});

test('the score cannot be higher than the number of questions', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();

    $this->actingAs($user)
        ->post(route('sets.test-attempts.store', $studySet), [
            'question_count' => 5,
            'correct_count' => 6,
        ])
        ->assertSessionHasErrors('correct_count');

    expect($studySet->testAttempts()->count())->toBe(0);
});

test('users cannot record scores on another user\'s set', function () {
    $studySet = StudySet::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('sets.test-attempts.store', $studySet), [
            'question_count' => 5,
            'correct_count' => 5,
        ])
        ->assertForbidden();

    expect($studySet->testAttempts()->count())->toBe(0);
});
