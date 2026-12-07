<?php

use App\Models\Course;
use App\Models\User;
use App\Models\VocabularyWord;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('the last 15 page shows the newest words, newest first', function () {
    $course = Course::factory()->create();

    foreach (range(1, 17) as $n) {
        Carbon::setTestNow(now()->addMinute());
        VocabularyWord::factory()->for($course)->create(['term' => "Word $n"]);
    }

    $this->actingAs($course->user)
        ->get(route('vocabulary.recent', $course))
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/RecentVocabulary')
            ->where('recentCount', 15)
            ->has('words', 15)
            ->where('words.0.term', 'Word 17')
            ->where('words.14.term', 'Word 3')
            ->has('words.0.level')
            ->has('words.0.starred'));
});

test('only the owner can see the last 15 page', function () {
    $course = Course::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('vocabulary.recent', $course))
        ->assertForbidden();
});

test('flashcards, learn, and match can focus on chosen words', function () {
    $course = Course::factory()->create();
    $words = VocabularyWord::factory()->for($course)->count(10)->create();
    $items = $words->take(3)->map(fn (VocabularyWord $word): string => 'v'.$word->id)->implode(',');

    $this->actingAs($course->user);

    foreach (['vocabulary.flashcards', 'vocabulary.learn', 'vocabulary.match', 'vocabulary.test'] as $route) {
        $this->get(route($route, $course).'?items='.$items.',v999999')
            ->assertInertia(fn (Assert $page) => $page
                ->has('cards', 10)
                ->where('focus', explode(',', $items)));
    }

    // A game on chosen words is the size of that group and shows no best time.
    $this->get(route('vocabulary.match', $course).'?items='.$items)
        ->assertInertia(fn (Assert $page) => $page->where('pairCount', 3)->where('bestMilliseconds', null));
    $this->get(route('vocabulary.match', $course))
        ->assertInertia(fn (Assert $page) => $page->where('pairCount', 6)->where('focus', []));
});
