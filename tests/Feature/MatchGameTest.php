<?php

use App\Models\Course;
use App\Models\CourseTest;
use App\Models\MatchGame;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use Inertia\Testing\AssertableInertia as Assert;

function matchSetWithCards(User $user, int $count): StudySet
{
    $studySet = StudySet::factory()->for($user)->create();
    $studySet->cards()->createMany(collect(range(1, $count))->map(fn (int $n): array => [
        'term' => "Term $n", 'definition' => "Definition $n", 'position' => $n,
    ])->all());

    return $studySet;
}

test('match opens for each kind of deck with up to six pairs', function () {
    $course = Course::factory()->create();
    VocabularyWord::factory()->for($course)->count(3)->create();
    $studySet = matchSetWithCards($course->user, 9);
    $courseTest = CourseTest::factory()->for($course)->create();

    $this->actingAs($course->user);

    $this->get(route('sets.match', $studySet))->assertInertia(fn (Assert $page) => $page
        ->component('study/Match')
        ->where('pairCount', 6)
        ->where('bestMilliseconds', null)
        ->where('deck.urls.matchGames', route('sets.match-games.store', $studySet, false)));

    $this->get(route('vocabulary.match', $course))->assertInertia(fn (Assert $page) => $page->where('pairCount', 3));
    $this->get(route('course-tests.match', $courseTest))->assertInertia(fn (Assert $page) => $page->where('pairCount', 3));
});

test('match keeps each student\'s best time for each deck', function () {
    $user = User::factory()->create();
    $studySet = matchSetWithCards($user, 8);
    $other = matchSetWithCards($user, 8);
    $store = fn (StudySet $set, int $ms) => $this->postJson(route('sets.match-games.store', $set), [
        'pair_count' => 6, 'milliseconds' => $ms, 'mistakes' => 1,
    ]);

    $this->actingAs($user);

    $store($studySet, 15000)->assertJson(['best_milliseconds' => 15000, 'is_new_best' => true, 'previous_best_milliseconds' => null]);
    $store($studySet, 18000)->assertJson(['best_milliseconds' => 15000, 'is_new_best' => false]);
    $store($studySet, 12000)->assertJson(['best_milliseconds' => 12000, 'is_new_best' => true, 'previous_best_milliseconds' => 15000]);
    $store($other, 30000)->assertJson(['is_new_best' => true]);

    $this->get(route('sets.match', $studySet))->assertInertia(fn (Assert $page) => $page->where('bestMilliseconds', 12000));
    $this->actingAs(User::factory()->create());
    expect(MatchGame::count())->toBe(4);
});

test('a smaller board is kept apart, and a bigger one is refused', function () {
    $user = User::factory()->create();
    $studySet = matchSetWithCards($user, 6);

    $this->actingAs($user);

    $this->postJson(route('sets.match-games.store', $studySet), ['pair_count' => 5, 'milliseconds' => 5000, 'mistakes' => 0])
        ->assertJson(['is_new_best' => true]);
    $this->get(route('sets.match', $studySet))->assertInertia(fn (Assert $page) => $page->where('bestMilliseconds', null));

    $small = matchSetWithCards($user, 3);
    $this->postJson(route('sets.match-games.store', $small), ['pair_count' => 4, 'milliseconds' => 5000, 'mistakes' => 0])
        ->assertStatus(422);
});

test('only the owner can play match on a deck', function () {
    $studySet = matchSetWithCards(User::factory()->create(), 4);

    $this->actingAs(User::factory()->create());
    $this->get(route('sets.match', $studySet))->assertForbidden();
    $this->postJson(route('sets.match-games.store', $studySet), ['pair_count' => 4, 'milliseconds' => 5000, 'mistakes' => 0])
        ->assertForbidden();
});
