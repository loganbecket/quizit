<?php

use App\Models\Card;
use App\Models\Course;
use App\Models\StudySet;
use App\Models\Unit;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function cardsInput(): array
{
    return [['term' => 'Stola', 'definition' => 'A dress'], ['term' => 'Palla', 'definition' => 'A shawl']];
}

test('a user can create a course', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('courses.store'), ['name' => 'Latin I', 'description' => 'Fall']);

    $course = Course::sole();
    $response->assertRedirect(route('courses.show', $course));
    expect($course->user_id)->toBe($user->id)
        ->and($course->name)->toBe('Latin I');
});

test('a course needs a name', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('courses.store'), ['name' => ''])
        ->assertSessionHasErrors('name');

    expect(Course::count())->toBe(0);
});

test('the library lists courses and only the sets that are not in a course', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create(['name' => 'Latin I']);
    Unit::factory()->for($course)->create();
    StudySet::factory()->for($user)->create(['course_id' => $course->id, 'title' => 'In course']);
    StudySet::factory()->for($user)->create(['title' => 'Loose']);
    Course::factory()->create(['name' => 'Someone else']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('sets/Index')
            ->has('courses', 1)
            ->where('courses.0.name', 'Latin I')
            ->where('courses.0.units_count', 1)
            ->where('courses.0.sets_count', 1)
            ->has('studySets', 1)
            ->where('studySets.0.title', 'Loose')
            ->where('courses', fn ($courses) => count($courses) === 1)
        );
});

test('every page shares the user\'s courses for the sidebar', function () {
    $user = User::factory()->create();
    Course::factory()->for($user)->create(['name' => 'Latin I']);
    Course::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('courses', 1)->where('courses.0.name', 'Latin I'));
});

test('the course page shows units in order with their sets', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $second = Unit::factory()->for($course)->create(['name' => 'Unit 2', 'position' => 2]);
    $first = Unit::factory()->for($course)->create(['name' => 'Unit 1', 'position' => 1]);
    StudySet::factory()->for($user)->has(Card::factory()->count(3))->create(['course_id' => $course->id, 'unit_id' => $second->id, 'title' => 'Gods']);
    StudySet::factory()->for($user)->create(['course_id' => $course->id, 'title' => 'Loose in course']);

    $this->actingAs($user)
        ->get(route('courses.show', $course))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('courses/Show')
            ->where('units.0.name', 'Unit 1')
            ->has('units.0.sets', 0)
            ->where('units.1.name', 'Unit 2')
            ->where('units.1.sets.0.title', 'Gods')
            ->where('units.1.sets.0.cards_count', 3)
            ->where('setsWithoutUnit.0.title', 'Loose in course')
        );
});

test('units are added to the end and can be renamed, moved, and deleted', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $this->actingAs($user);

    foreach (['Unit 1', 'Unit 2', 'Unit 3'] as $name) {
        $this->post(route('units.store', $course), ['name' => $name])->assertRedirect();
    }

    $names = fn () => $course->units()->pluck('name')->all();
    expect($names())->toBe(['Unit 1', 'Unit 2', 'Unit 3']);

    $unit3 = Unit::firstWhere('name', 'Unit 3');
    $this->patch(route('units.move', $unit3), ['direction' => 'up']);
    expect($names())->toBe(['Unit 1', 'Unit 3', 'Unit 2']);

    $this->patch(route('units.move', Unit::firstWhere('name', 'Unit 1')), ['direction' => 'up']);
    expect($names())->toBe(['Unit 1', 'Unit 3', 'Unit 2']);

    $this->patch(route('units.update', $unit3), ['name' => 'Mythology']);
    expect($names())->toBe(['Unit 1', 'Mythology', 'Unit 2']);

    $set = StudySet::factory()->for($user)->create(['course_id' => $course->id, 'unit_id' => $unit3->id]);
    $this->delete(route('units.destroy', $unit3));
    expect($names())->toBe(['Unit 1', 'Unit 2'])
        ->and($set->fresh()->unit_id)->toBeNull()
        ->and($set->fresh()->course_id)->toBe($course->id);
});

test('deleting a course keeps its sets in the library', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $unit = Unit::factory()->for($course)->create();
    $set = StudySet::factory()->for($user)->create(['course_id' => $course->id, 'unit_id' => $unit->id]);

    $this->actingAs($user)
        ->delete(route('courses.destroy', $course))
        ->assertRedirect(route('dashboard'));

    expect(Course::count())->toBe(0)
        ->and(Unit::count())->toBe(0)
        ->and($set->fresh())->not->toBeNull()
        ->and($set->fresh()->course_id)->toBeNull()
        ->and($set->fresh()->unit_id)->toBeNull();
});

test('a set can be created in a course and unit', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $unit = Unit::factory()->for($course)->create();

    $this->actingAs($user)->post(route('sets.store'), [
        'title' => 'Gods',
        'course_id' => $course->id,
        'unit_id' => $unit->id,
        'cards' => cardsInput(),
    ])->assertRedirect();

    $set = StudySet::sole();
    expect($set->course_id)->toBe($course->id)->and($set->unit_id)->toBe($unit->id);
});

test('a set can be moved to another course or out of its course', function () {
    $user = User::factory()->create();
    [$latin, $greek] = Course::factory()->for($user)->count(2)->create();
    $set = StudySet::factory()->for($user)->has(Card::factory()->count(2))->create(['course_id' => $latin->id]);

    $this->actingAs($user)->put(route('sets.update', $set), ['title' => 'Moved', 'course_id' => $greek->id, 'cards' => cardsInput()]);
    expect($set->fresh()->course_id)->toBe($greek->id);

    $this->put(route('sets.update', $set), ['title' => 'Moved', 'course_id' => null, 'unit_id' => null, 'cards' => cardsInput()]);
    expect($set->fresh()->course_id)->toBeNull();
});

test('a set cannot use another user\'s course or a unit from a different course', function () {
    $user = User::factory()->create();
    $mine = Course::factory()->for($user)->create();
    $otherCourseUnit = Unit::factory()->for(Course::factory()->for($user))->create();
    $someoneElses = Course::factory()->create();

    $this->actingAs($user)
        ->post(route('sets.store'), ['title' => 'A', 'course_id' => $someoneElses->id, 'cards' => cardsInput()])
        ->assertSessionHasErrors('course_id');

    $this->post(route('sets.store'), ['title' => 'B', 'course_id' => $mine->id, 'unit_id' => $otherCourseUnit->id, 'cards' => cardsInput()])
        ->assertSessionHasErrors('unit_id');

    $this->post(route('sets.store'), ['title' => 'C', 'unit_id' => $otherCourseUnit->id, 'cards' => cardsInput()])
        ->assertSessionHasErrors('unit_id');

    expect(StudySet::count())->toBe(0);
});

test('the new set form can start in a course and unit', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $unit = Unit::factory()->for($course)->create();
    $otherUnit = Unit::factory()->create();

    $this->actingAs($user)
        ->get(route('sets.create', ['course' => $course->id, 'unit' => $unit->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('courseId', $course->id)
            ->where('unitId', $unit->id)
            ->where('courses.0.units.0.id', $unit->id)
        );

    $this->get(route('sets.create', ['course' => $course->id, 'unit' => $otherUnit->id]))
        ->assertInertia(fn (Assert $page) => $page->where('courseId', $course->id)->where('unitId', null));

    $this->get(route('sets.create', ['course' => Course::factory()->create()->id]))
        ->assertInertia(fn (Assert $page) => $page->where('courseId', null));
});

test('set pages include the course and unit for breadcrumbs', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create(['name' => 'Latin I']);
    $unit = Unit::factory()->for($course)->create(['name' => 'Unit 1']);
    $set = StudySet::factory()->for($user)->has(Card::factory()->count(2))->create(['course_id' => $course->id, 'unit_id' => $unit->id]);

    $this->actingAs($user)
        ->get(route('sets.show', $set))
        ->assertInertia(fn (Assert $page) => $page
            ->where('studySet.course.name', 'Latin I')
            ->where('studySet.unit.name', 'Unit 1')
        );
});

test('users cannot see or change another user\'s course or units', function (string $method, Closure $route) {
    $course = Course::factory()->create();
    $unit = Unit::factory()->for($course)->create();

    $this->actingAs(User::factory()->create())
        ->{$method}($route($course, $unit), ['name' => 'Taken', 'direction' => 'up'])
        ->assertForbidden();

    expect($course->fresh()->name)->not->toBe('Taken')
        ->and($unit->fresh())->not->toBeNull();
})->with([
    'view course' => ['get', fn ($course) => route('courses.show', $course)],
    'edit course' => ['put', fn ($course) => route('courses.update', $course)],
    'delete course' => ['delete', fn ($course) => route('courses.destroy', $course)],
    'add unit' => ['post', fn ($course) => route('units.store', $course)],
    'rename unit' => ['patch', fn ($course, $unit) => route('units.update', $unit)],
    'move unit' => ['patch', fn ($course, $unit) => route('units.move', $unit)],
    'delete unit' => ['delete', fn ($course, $unit) => route('units.destroy', $unit)],
]);

test('a set outside any course can be moved into a course and unit', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $unit = Unit::factory()->for($course)->create(['name' => 'Unit 1']);
    $set = StudySet::factory()->for($user)->create(['updated_at' => now()->subDay()]);
    $updatedAt = $set->updated_at->toIso8601String();

    $this->actingAs($user)
        ->from(route('dashboard'))
        ->patch(route('sets.placement.update', $set), ['course_id' => $course->id, 'unit_id' => $unit->id])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();

    $set->refresh();
    expect($set->course_id)->toBe($course->id)
        ->and($set->unit_id)->toBe($unit->id)
        ->and($set->updated_at->toIso8601String())->toBe($updatedAt);
});

test('a set can be moved between units and out of its unit', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    [$first, $second] = Unit::factory()->for($course)->count(2)->create();
    $set = StudySet::factory()->for($user)->create(['course_id' => $course->id, 'unit_id' => $first->id]);
    $this->actingAs($user);

    $this->patch(route('sets.placement.update', $set), ['course_id' => $course->id, 'unit_id' => $second->id]);
    expect($set->fresh()->unit_id)->toBe($second->id);

    $this->patch(route('sets.placement.update', $set), ['course_id' => $course->id, 'unit_id' => null]);
    expect($set->fresh()->unit_id)->toBeNull()
        ->and($set->fresh()->course_id)->toBe($course->id);
});

test('a set cannot be moved into another user\'s course or a unit from a different course', function () {
    $user = User::factory()->create();
    $mine = Course::factory()->for($user)->create();
    $otherUnit = Unit::factory()->for(Course::factory()->for($user))->create();
    $set = StudySet::factory()->for($user)->create();
    $this->actingAs($user);

    $this->patch(route('sets.placement.update', $set), ['course_id' => Course::factory()->create()->id])
        ->assertSessionHasErrors('course_id');
    $this->patch(route('sets.placement.update', $set), ['course_id' => $mine->id, 'unit_id' => $otherUnit->id])
        ->assertSessionHasErrors('unit_id');

    expect($set->fresh()->course_id)->toBeNull();
});

test('users cannot move another user\'s set', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    $set = StudySet::factory()->create();

    $this->actingAs($user)
        ->patch(route('sets.placement.update', $set), ['course_id' => $course->id])
        ->assertForbidden();

    expect($set->fresh()->course_id)->toBeNull();
});

test('the library gives each course its units for the move dialog', function () {
    $user = User::factory()->create();
    $course = Course::factory()->for($user)->create();
    Unit::factory()->for($course)->create(['name' => 'Unit 2', 'position' => 2]);
    Unit::factory()->for($course)->create(['name' => 'Unit 1', 'position' => 1]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('courses.0.units.0.name', 'Unit 1')
            ->where('courses.0.units.1.name', 'Unit 2')
        );
});
