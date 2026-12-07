<?php

use App\Models\Course;
use App\Models\MatchGame;
use App\Models\StudyEvent;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use App\Support\DeckItem;
use App\Support\StudyProgress;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('the library and course pages count how well each term is known', function () {
    $course = Course::factory()->create();
    $user = $course->user;
    [$known, $missed] = VocabularyWord::factory()->for($course)->count(2)->create();
    $courseSet = StudySet::factory()->for($user)->create(['course_id' => $course->id]);
    $courseSet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);
    $courseSet->vocabularyWords()->attach($missed);
    $looseSet = StudySet::factory()->for($user)->create();
    $looseCard = $looseSet->cards()->create(['term' => 'Stola', 'definition' => 'Dress', 'position' => 1]);

    foreach (range(1, 3) as $n) {
        StudyEvent::record($user, DeckItem::fromWord($known), 'test', 'written', true);
    }
    StudyEvent::record($user, DeckItem::fromWord($missed), 'test', 'written', false);
    StudyEvent::record($user, DeckItem::fromCard($looseCard), 'learn', 'written', true);

    $this->actingAs($user);

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('courses.0.progress', ['new' => 1, 'learning' => 1, 'familiar' => 0, 'known' => 1])
        ->where('studySets.0.progress', ['new' => 0, 'learning' => 0, 'familiar' => 1, 'known' => 0])
        ->has('studyHours', 1));

    $this->get(route('courses.show', $course))->assertInertia(fn (Assert $page) => $page
        ->where('progress', ['new' => 1, 'learning' => 1, 'familiar' => 0, 'known' => 1])
        ->where('setsWithoutUnit.0.progress', ['new' => 1, 'learning' => 1, 'familiar' => 0, 'known' => 0]));
});

test('study hours list each hour once, newest last, and ignore other students and old study', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);

    Carbon::setTestNow('2025-01-01 10:00:00');
    StudyEvent::record($user, DeckItem::fromCard($card), 'flashcards', null, true);
    Carbon::setTestNow('2026-12-05 21:15:00');
    StudyEvent::record($user, DeckItem::fromCard($card), 'flashcards', null, true);
    StudyEvent::record($user, DeckItem::fromCard($card), 'flashcards', null, false);
    Carbon::setTestNow('2026-12-06 08:40:00');
    MatchGame::create(['user_id' => $user->id, 'matchable_type' => $studySet->getMorphClass(), 'matchable_id' => $studySet->id, 'pair_count' => 2, 'milliseconds' => 4000, 'mistakes' => 0]);
    StudyEvent::record(User::factory()->create(), DeckItem::fromCard($card), 'flashcards', null, true);

    expect(StudyProgress::studyHours($user))->toBe(['2026-12-05T21:00:00Z', '2026-12-06T08:00:00Z']);
});
