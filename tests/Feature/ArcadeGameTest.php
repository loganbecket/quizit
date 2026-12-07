<?php

use App\Models\ArcadeScore;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\MatchGame;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use Inertia\Testing\AssertableInertia as Assert;

function arcadeSet(User $user, int $count): StudySet
{
    $studySet = StudySet::factory()->for($user)->create();
    $studySet->cards()->createMany(collect(range(1, $count))->map(fn (int $n): array => [
        'term' => "Term $n", 'definition' => "Definition $n", 'position' => $n,
    ])->all());

    return $studySet;
}

test('the games page lists match and the arcade games for each kind of deck', function () {
    $course = Course::factory()->create();
    VocabularyWord::factory()->for($course)->count(3)->create();
    $studySet = arcadeSet($course->user, 4);
    $courseTest = CourseTest::factory()->for($course)->create();

    $this->actingAs($course->user);

    $this->get(route('sets.games', $studySet))->assertInertia(fn (Assert $page) => $page
        ->component('study/Games')
        ->has('games', 4)
        ->where('games.0.key', 'match')
        ->where('games.0.href', route('sets.match', $studySet, false))
        ->where('games.1.key', 'falling-words')
        ->where('games.1.href', route('sets.games.show', [$studySet, 'falling-words'], false))
        ->where('games.2.key', 'asteroid-tap')
        ->where('games.3.key', 'blitz')
        ->where('focusCount', null)
        ->where('deck.urls.games', route('sets.games', $studySet, false)));

    $this->get(route('vocabulary.games', $course))->assertInertia(fn (Assert $page) => $page
        ->where('games.3.href', route('vocabulary.games.show', [$course, 'blitz'], false)));
    $this->get(route('course-tests.games', $courseTest))->assertInertia(fn (Assert $page) => $page
        ->where('games.1.href', route('course-tests.games.show', [$courseTest, 'falling-words'], false)));
});

test('each arcade game opens with the student\'s high score', function () {
    $user = User::factory()->create();
    $studySet = arcadeSet($user, 4);

    $this->actingAs($user);

    foreach (['falling-words' => 'FallingWords', 'asteroid-tap' => 'AsteroidTap', 'blitz' => 'Blitz'] as $game => $page) {
        $this->get(route('sets.games.show', [$studySet, $game]))->assertInertia(fn (Assert $inertia) => $inertia
            ->component("study/games/$page")
            ->has('cards', 4)
            ->where('focus', [])
            ->where('best', null)
            ->where('game.key', $game)
            ->where('game.scoresUrl', route('sets.game-scores.store', [$studySet, $game], false)));
    }

    $this->get(route('sets.games.show', [$studySet, 'pinball']))->assertNotFound();
});

test('arcade games keep each student\'s high score for each game and deck', function () {
    $user = User::factory()->create();
    $studySet = arcadeSet($user, 4);
    $other = arcadeSet($user, 4);
    $store = fn (StudySet $set, string $game, int $score) => $this->postJson(route('sets.game-scores.store', [$set, $game]), [
        'score' => $score, 'correct' => 5, 'missed' => 2,
    ]);

    $this->actingAs($user);

    $store($studySet, 'blitz', 300)->assertJson(['best' => 300, 'is_new_best' => true, 'previous_best' => null]);
    $store($studySet, 'blitz', 200)->assertJson(['best' => 300, 'is_new_best' => false]);
    $store($studySet, 'blitz', 450)->assertJson(['best' => 450, 'is_new_best' => true, 'previous_best' => 300]);
    $store($studySet, 'falling-words', 100)->assertJson(['is_new_best' => true]);
    $store($other, 'blitz', 50)->assertJson(['is_new_best' => true]);

    $this->get(route('sets.games.show', [$studySet, 'blitz']))->assertInertia(fn (Assert $page) => $page->where('best', 450));
    $this->get(route('sets.games', $studySet))->assertInertia(fn (Assert $page) => $page
        ->where('games.1.best', 100)
        ->where('games.2.best', null)
        ->where('games.3.best', 450));

    expect(ArcadeScore::count())->toBe(5);

    $this->actingAs(User::factory()->create());
    $this->postJson(route('sets.game-scores.store', [$studySet, 'blitz']), ['score' => 1, 'correct' => 1, 'missed' => 0])
        ->assertForbidden();
});

test('a game on chosen terms carries them along and shows no best', function () {
    $user = User::factory()->create();
    $studySet = arcadeSet($user, 5);
    $keys = $studySet->cards->take(3)->map(fn ($card): string => 'c'.$card->id)->implode(',');
    MatchGame::create(['user_id' => $user->id, 'matchable_type' => $studySet->getMorphClass(), 'matchable_id' => $studySet->id, 'pair_count' => 5, 'milliseconds' => 9000, 'mistakes' => 0]);

    $this->actingAs($user);

    $this->get(route('sets.games', $studySet))->assertInertia(fn (Assert $page) => $page->where('games.0.best', 9000));
    $this->get(route('sets.games', [$studySet, 'items' => $keys]))->assertInertia(fn (Assert $page) => $page
        ->where('focusCount', 3)
        ->where('games.0.best', null)
        ->where('games.0.href', route('sets.match', $studySet, false).'?items='.$keys)
        ->where('games.2.href', route('sets.games.show', [$studySet, 'asteroid-tap'], false).'?items='.$keys));
    $this->get(route('sets.games.show', [$studySet, 'blitz', 'items' => $keys]))->assertInertia(fn (Assert $page) => $page
        ->has('focus', 3));
});

test('games need at least two terms and belong to the deck\'s owner', function () {
    $user = User::factory()->create();
    $small = arcadeSet($user, 1);

    $this->actingAs($user);
    $this->get(route('sets.games', $small))->assertRedirect(route('sets.show', $small, false));
    $this->get(route('sets.games.show', [$small, 'blitz']))->assertRedirect(route('sets.show', $small, false));

    $this->actingAs(User::factory()->create());
    $this->get(route('sets.games', arcadeSet($user, 3)))->assertForbidden();
});
