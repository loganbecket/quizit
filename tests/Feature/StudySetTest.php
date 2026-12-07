<?php

use App\Models\Card;
use App\Models\StudySet;
use App\Models\TestAttempt;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $studySet = StudySet::factory()->create();

    $this->get(route('sets.show', $studySet))->assertRedirect(route('login'));
});

test('the dashboard lists only the user\'s own sets with their card count and last score', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->has(Card::factory()->count(3))->create();
    TestAttempt::factory()->for($studySet, 'testable')->for($user)->create([
        'correct_count' => 1,
        'question_count' => 3,
        'created_at' => now()->subDay(),
    ]);
    TestAttempt::factory()->for($studySet, 'testable')->for($user)->create(['correct_count' => 3, 'question_count' => 3]);
    StudySet::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('sets/Index')
            ->has('studySets', 1)
            ->where('studySets.0.id', $studySet->id)
            ->where('studySets.0.cards_count', 3)
            ->where('studySets.0.last_score.correct_count', 3)
        );
});

test('a user can create a set with its cards in order', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('sets.store'), [
        'title' => 'Latin',
        'description' => 'Quiz review',
        'cards' => [
            ['term' => 'Stola', 'definition' => 'A dress for women'],
            ['term' => 'Palla', 'definition' => 'A shawl for women'],
        ],
    ]);

    $studySet = $user->studySets()->sole();
    $response->assertRedirect(route('sets.show', $studySet));
    expect($studySet->title)->toBe('Latin')
        ->and($studySet->cards->pluck('term')->all())->toBe(['Stola', 'Palla']);
});

test('a set needs a title and at least two complete cards', function (array $input, string $errorKey) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('sets.store'), $input)
        ->assertSessionHasErrors($errorKey);

    expect(StudySet::count())->toBe(0);
})->with([
    'missing title' => [
        ['title' => '', 'cards' => [['term' => 'a', 'definition' => 'b'], ['term' => 'c', 'definition' => 'd']]],
        'title',
    ],
    'only one card' => [
        ['title' => 'Set', 'cards' => [['term' => 'a', 'definition' => 'b']]],
        'cards',
    ],
    'card without a definition' => [
        ['title' => 'Set', 'cards' => [['term' => 'a', 'definition' => 'b'], ['term' => 'c', 'definition' => '']]],
        'cards.1.definition',
    ],
]);

test('updating a set replaces its cards', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->has(Card::factory()->count(3))->create();

    $this->actingAs($user)
        ->put(route('sets.update', $studySet), [
            'title' => 'Renamed',
            'cards' => [
                ['term' => 'Zeus', 'definition' => 'King of the gods'],
                ['term' => 'Hera', 'definition' => 'Queen of the gods'],
            ],
        ])
        ->assertRedirect(route('sets.show', $studySet));

    $studySet->refresh();
    expect($studySet->title)->toBe('Renamed')
        ->and($studySet->cards->pluck('term')->all())->toBe(['Zeus', 'Hera'])
        ->and(Card::count())->toBe(2);
});

test('a user can delete a set', function () {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->has(Card::factory()->count(2))->create();

    $this->actingAs($user)
        ->delete(route('sets.destroy', $studySet))
        ->assertRedirect(route('dashboard'));

    expect(StudySet::count())->toBe(0)->and(Card::count())->toBe(0);
});

test('the study pages show the set\'s cards', function (string $routeName, string $component) {
    $user = User::factory()->create();
    $studySet = StudySet::factory()->for($user)->has(Card::factory()->count(4))->create();

    $this->actingAs($user)
        ->get(route($routeName, $studySet))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component($component)
            ->when(str_starts_with($component, 'sets/'), fn (Assert $page) => $page->where('studySet.id', $studySet->id))
            ->when(str_starts_with($component, 'study/'), fn (Assert $page) => $page->where('deck.urls.home', route('sets.show', $studySet, false)))
            ->has('cards', 4)
        );
})->with([
    'set page' => ['sets.show', 'sets/Show'],
    'edit page' => ['sets.edit', 'sets/Edit'],
    'flashcards' => ['sets.flashcards', 'study/Flashcards'],
    'test' => ['sets.test', 'study/Test'],
]);

test('users cannot see or change another user\'s set', function (string $method, string $routeName) {
    $studySet = StudySet::factory()->has(Card::factory()->count(2))->create();

    $this->actingAs(User::factory()->create())
        ->{$method}(route($routeName, $studySet), [
            'title' => 'Taken',
            'cards' => [['term' => 'a', 'definition' => 'b'], ['term' => 'c', 'definition' => 'd']],
        ])
        ->assertForbidden();

    expect($studySet->fresh())->not->toBeNull()
        ->and($studySet->fresh()->title)->not->toBe('Taken');
})->with([
    'view' => ['get', 'sets.show'],
    'edit' => ['get', 'sets.edit'],
    'flashcards' => ['get', 'sets.flashcards'],
    'test' => ['get', 'sets.test'],
    'results' => ['get', 'sets.results'],
    'update' => ['put', 'sets.update'],
    'delete' => ['delete', 'sets.destroy'],
]);
