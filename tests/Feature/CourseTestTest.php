<?php

use App\Http\Controllers\CourseTestController;
use App\Models\Card;
use App\Models\Course;
use App\Models\CourseTest;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\Unit;
use App\Models\User;
use App\Models\VocabularyWord;
use App\Support\StudyDeck;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A course with two units. Unit 1 has sets A and B and two words; unit 2 has set C and one
 * word; set D and one word have no unit. Set A also includes unit 2's word.
 *
 * @return array<string, mixed>
 */
function examCourse(): array
{
    $course = Course::factory()->create();
    $unit1 = Unit::factory()->for($course)->create(['name' => 'Unit 1', 'position' => 1]);
    $unit2 = Unit::factory()->for($course)->create(['name' => 'Unit 2', 'position' => 2]);
    $set = fn (string $title, ?Unit $unit) => StudySet::factory()->for($course->user)->has(Card::factory()->count(2))
        ->create(['title' => $title, 'course_id' => $course->id, 'unit_id' => $unit?->id]);

    $data = [
        'course' => $course,
        'unit1' => $unit1,
        'unit2' => $unit2,
        'A' => $set('A', $unit1),
        'B' => $set('B', $unit1),
        'C' => $set('C', $unit2),
        'D' => $set('D', null),
        'w1' => VocabularyWord::factory()->for($course)->create(['unit_id' => $unit1->id]),
        'w2' => VocabularyWord::factory()->for($course)->create(['unit_id' => $unit1->id]),
        'w3' => VocabularyWord::factory()->for($course)->create(['unit_id' => $unit2->id]),
        'w4' => VocabularyWord::factory()->for($course)->create(['unit_id' => null]),
    ];
    $data['A']->vocabularyWords()->attach($data['w3']);

    return $data;
}

function saveTest(Course $course, array $selection, string $name = 'Test'): CourseTest
{
    test()->actingAs($course->user)
        ->post(route('course-tests.store', $course), ['name' => $name, 'selection' => $selection])
        ->assertSessionHasNoErrors();

    return CourseTest::latest('id')->first();
}

function termKeys(CourseTest $courseTest): array
{
    $keys = [];
    test()->get(route('course-tests.test', $courseTest))
        ->assertInertia(function (Assert $page) use (&$keys) {
            $keys = collect($page->toArray()['props']['cards'])->pluck('id')->sort()->values()->all();

            return $page;
        });

    return $keys;
}

function keysFor(array $sets = [], array $words = []): array
{
    return collect($sets)->flatMap(fn (StudySet $set) => $set->cards->map(fn ($card) => 'c'.$card->id))
        ->merge(collect($words)->map(fn (VocabularyWord $word) => 'v'.$word->id))
        ->unique()->sort()->values()->all();
}

test('a final exam includes everything in the course, even content added later', function () {
    $c = examCourse();
    $exam = saveTest($c['course'], ['all' => true], 'Final exam');

    expect(termKeys($exam))->toBe(keysFor([$c['A'], $c['B'], $c['C'], $c['D']], [$c['w1'], $c['w2'], $c['w3'], $c['w4']]));

    $late = VocabularyWord::factory()->for($c['course'])->create();
    expect(termKeys($exam))->toContain('v'.$late->id);
});

test('a unit test covers the unit\'s sets and vocabulary, plus words that its sets include', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['units' => [$c['unit1']->id]]);

    expect(termKeys($test))->toBe(keysFor([$c['A'], $c['B']], [$c['w1'], $c['w2'], $c['w3']]));
});

test('a test can pick single sets across units, and vocabulary on its own', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['sets' => [$c['B']->id, $c['C']->id], 'vocabulary_without_unit' => true]);
    expect(termKeys($test))->toBe(keysFor([$c['B'], $c['C']], [$c['w4']]));

    $vocabOnly = saveTest($c['course'], ['vocabulary_units' => [$c['unit2']->id], 'vocabulary_without_unit' => true]);
    expect(termKeys($vocabOnly))->toBe(keysFor([], [$c['w3'], $c['w4']]));
});

test('a word that is in a chosen set and chosen on its own appears once', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['sets' => [$c['A']->id], 'vocabulary_units' => [$c['unit2']->id]]);

    expect(termKeys($test))->toBe(keysFor([$c['A']], [$c['w3']]))
        ->and(count(termKeys($test)))->toBe(3);
});

test('a test can cover words that were checked one by one', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['words' => [$c['w1']->id, $c['w4']->id]], 'Sheets 3 and 4');

    expect(termKeys($test))->toBe(keysFor([], [$c['w1'], $c['w4']]))
        ->and(CourseTestController::describe($test))->toBe(['2 chosen words']);

    // Chosen words combine with the rest of a selection without repeats.
    $mixed = saveTest($c['course'], ['vocabulary_units' => [$c['unit1']->id], 'words' => [$c['w1']->id, $c['w3']->id]]);
    expect(termKeys($mixed))->toBe(keysFor([], [$c['w1'], $c['w2'], $c['w3']]));

    // Deleting a chosen word drops it from the test.
    $c['w4']->delete();
    expect(StudyDeck::forCourseTest($test->refresh())->items->keys()->all())->toBe(['v'.$c['w1']->id])
        ->and(CourseTestController::describe($test))->toBe(['1 chosen word']);
});

test('chosen words must come from the course and add up to two', function () {
    $c = examCourse();
    $this->actingAs($c['course']->user);

    $this->post(route('course-tests.store', $c['course']), ['name' => 'One', 'selection' => ['words' => [$c['w1']->id]]])
        ->assertSessionHasErrors('selection');

    $this->post(route('course-tests.store', $c['course']), ['name' => 'Other', 'selection' => ['words' => [$c['w1']->id, VocabularyWord::factory()->create()->id]]])
        ->assertSessionHasErrors('selection.words.1');

    expect(CourseTest::count())->toBe(0);
});

test('a test needs at least two terms and only this course\'s content', function () {
    $c = examCourse();
    $this->actingAs($c['course']->user);

    $this->post(route('course-tests.store', $c['course']), ['name' => 'Empty', 'selection' => []])
        ->assertSessionHasErrors('selection');

    $this->post(route('course-tests.store', $c['course']), ['name' => 'Other', 'selection' => ['sets' => [StudySet::factory()->create()->id]]])
        ->assertSessionHasErrors('selection.sets.0');

    expect(CourseTest::count())->toBe(0);
});

test('taking a course test records results on the test page', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['sets' => [$c['D']->id]], 'Quiz');
    $cards = $c['D']->cards;

    $this->post(route('course-tests.test-attempts.store', $test), [
        'answers' => [
            ['item' => 'c'.$cards[0]->id, 'kind' => 'true_false', 'correct' => true],
            ['item' => 'c'.$cards[1]->id, 'kind' => 'true_false', 'correct' => false],
        ],
    ])->assertRedirect();

    $this->post(route('course-tests.test-attempts.store', $test), [
        'answers' => [['item' => 'c'.$c['A']->cards[0]->id, 'kind' => 'true_false', 'correct' => true]],
    ])->assertStatus(422);

    $this->get(route('course-tests.show', $test))
        ->assertInertia(fn (Assert $page) => $page
            ->component('courseTests/Show')
            ->where('courseTest.summary', ['D'])
            ->where('courseTest.term_count', 2)
            ->where('stats.tests_taken', 1)
            ->where('stats.latest', 50)
        );
});

test('a test can be edited and deleted, and deleting removes its scores', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['all' => true]);
    $test->testAttempts()->make(['correct_count' => 1, 'question_count' => 1])->user()->associate($c['course']->user)->save();

    $this->put(route('course-tests.update', $test), ['name' => 'Unit 2 test', 'selection' => ['units' => [$c['unit2']->id]]])
        ->assertRedirect(route('course-tests.show', $test));
    expect($test->fresh()->name)->toBe('Unit 2 test')
        ->and($test->fresh()->normalizedSelection()['units'])->toBe([$c['unit2']->id]);

    $this->delete(route('course-tests.destroy', $test))->assertRedirect(route('courses.show', $c['course']));
    expect(CourseTest::count())->toBe(0)->and(TestAttempt::count())->toBe(0);
});

test('the builder can start with a unit chosen', function () {
    $c = examCourse();

    $this->actingAs($c['course']->user)
        ->get(route('course-tests.create', [$c['course'], 'unit' => $c['unit2']->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/TestBuilder')
            ->where('initial.name', 'Unit 2 test')
            ->where('initial.selection.units', [$c['unit2']->id])
            ->has('units', 2)
            ->has('setsWithoutUnit', 1)
            ->has('words', 4)
        );
});

test('the course page lists its tests and vocabulary count', function () {
    $c = examCourse();
    saveTest($c['course'], ['units' => [$c['unit1']->id]], 'Unit 1 test');

    $this->get(route('courses.show', $c['course']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('vocabularyCount', 4)
            ->where('tests.0.name', 'Unit 1 test')
            ->where('tests.0.summary', ['All of Unit 1'])
        );
});

test('deleting a course removes its tests and their scores but keeps its sets', function () {
    $c = examCourse();
    $test = saveTest($c['course'], ['all' => true]);
    $test->testAttempts()->make(['correct_count' => 1, 'question_count' => 1])->user()->associate($c['course']->user)->save();
    $c['course']->testAttempts()->make(['correct_count' => 1, 'question_count' => 1])->user()->associate($c['course']->user)->save();

    $this->delete(route('courses.destroy', $c['course']));

    expect(CourseTest::count())->toBe(0)
        ->and(TestAttempt::count())->toBe(0)
        ->and(VocabularyWord::count())->toBe(0)
        ->and(StudySet::count())->toBe(4);
});

test('users cannot see, take, or change another user\'s course test', function () {
    $c = examCourse();
    $test = CourseTest::factory()->for($c['course'])->create();
    $this->actingAs(User::factory()->create());

    $this->get(route('course-tests.show', $test))->assertForbidden();
    $this->get(route('course-tests.test', $test))->assertForbidden();
    $this->get(route('course-tests.create', $c['course']))->assertForbidden();
    $this->put(route('course-tests.update', $test), ['name' => 'x', 'selection' => ['all' => true]])->assertForbidden();
    $this->delete(route('course-tests.destroy', $test))->assertForbidden();
});

test('the test window starts a test on the picks and reuses it for the same picks', function () {
    $data = examCourse();
    $course = $data['course'];
    $data['w1']->update(['memo' => 'Vocab sheet 2']);
    $data['w4']->update(['memo' => 'Vocab sheet 10']);
    $picks = ['sets' => [$data['D']->id], 'memos' => ['Vocab sheet 10', 'Vocab sheet 2']];

    $this->actingAs($course->user);

    $first = $this->post(route('course-tests.start', $course), ['selection' => $picks]);
    $courseTest = $course->tests()->sole();
    $first->assertRedirect(route('course-tests.test', $courseTest));

    expect($courseTest->name)->toBe('D, Vocab sheet 2, and Vocab sheet 10')
        ->and(termKeys($courseTest))->toBe(keysFor([$data['D']], [$data['w1'], $data['w4']]));

    // The same picks in another order open the same test. Different picks make a new one.
    $this->post(route('course-tests.start', $course), ['selection' => [...$picks, 'memos' => array_reverse($picks['memos'])]])
        ->assertRedirect(route('course-tests.test', $courseTest));
    $this->post(route('course-tests.start', $course), ['selection' => ['all' => true]]);

    expect($course->tests()->pluck('name')->all())->toBe(['D, Vocab sheet 2, and Vocab sheet 10', "Everything in {$course->name}"]);
});

test('the test window needs two terms, and only this course\'s memos and the owner', function () {
    $data = examCourse();
    $course = $data['course'];
    VocabularyWord::factory()->create(['memo' => 'Elsewhere']);

    $this->actingAs($course->user)
        ->post(route('course-tests.start', $course), ['selection' => ['memos' => ['Elsewhere']]])
        ->assertSessionHasErrors('selection.memos.0');
    $this->post(route('course-tests.start', $course), ['selection' => ['words' => [$data['w1']->id]]])
        ->assertSessionHasErrors('selection');

    $this->actingAs(User::factory()->create())
        ->post(route('course-tests.start', $course), ['selection' => ['all' => true]])
        ->assertForbidden();

    expect($course->tests()->count())->toBe(0);
});

test('the course page has what the test window needs', function () {
    $data = examCourse();
    $data['w2']->update(['memo' => 'Sheet 1']);

    $this->actingAs($data['course']->user)
        ->get(route('courses.show', $data['course']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('testPicker.units', 2)
            ->has('testPicker.words', 4)
            ->where('testPicker.words.1.memo', 'Sheet 1'));
});
