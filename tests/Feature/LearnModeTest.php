<?php

use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudyEvent;
use App\Models\StudySet;
use App\Models\User;
use App\Models\VocabularyWord;
use Inertia\Testing\AssertableInertia as Assert;

test('learn mode opens for sets, vocabulary, and course tests', function () {
    $course = Course::factory()->create();
    VocabularyWord::factory()->for($course)->count(3)->create();
    $studySet = StudySet::factory()->for($course->user)->create(['course_id' => $course->id]);
    $studySet->cards()->createMany([
        ['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1],
        ['term' => 'Stola', 'definition' => 'Dress', 'position' => 2],
    ]);
    $courseTest = CourseTest::factory()->for($course)->create(['selection' => ['all' => true]]);

    $this->actingAs($course->user);

    foreach ([route('sets.learn', $studySet), route('vocabulary.learn', $course), route('course-tests.learn', $courseTest)] as $url) {
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('study/Learn')
            ->where('deck.urls.learn', parse_url($url, PHP_URL_PATH))
            ->has('cards.0.knowledge')
            ->has('cards.0.starred'));
    }
});

test('learn mode needs at least two terms and the owner', function () {
    $studySet = StudySet::factory()->create();
    $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);

    $this->actingAs($studySet->user)->get(route('sets.learn', $studySet))->assertRedirect(route('sets.show', $studySet));
    $this->actingAs(User::factory()->create())->get(route('sets.learn', $studySet))->assertForbidden();
});

test('learn mode answers count as study events with their question kind', function () {
    $studySet = StudySet::factory()->create();
    $card = $studySet->cards()->create(['term' => 'Apollo', 'definition' => 'Sun god', 'position' => 1]);

    $this->actingAs($studySet->user)
        ->postJson(route('study-events.store'), ['events' => [
            ['item' => 'c'.$card->id, 'source' => 'learn', 'kind' => 'multiple_choice', 'correct' => true],
            ['item' => 'c'.$card->id, 'source' => 'learn', 'kind' => 'written', 'correct' => true],
            ['item' => 'c'.$card->id, 'source' => 'learn', 'kind' => 'written', 'correct' => true],
        ]])
        ->assertJsonPath('knowledge.c'.$card->id.'.level', 'known');

    expect(StudyEvent::pluck('question_kind')->all())->toBe(['multiple_choice', 'written', 'written']);
});
