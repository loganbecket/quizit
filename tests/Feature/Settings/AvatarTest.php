<?php

use App\Models\User;
use App\Support\Avatars;
use Inertia\Testing\AssertableInertia as Assert;

function avatarChoices(array $overrides = []): array
{
    return [
        'hair' => 'bun',
        'hairColor' => '#ff4fa3',
        'skin' => '#d08b5b',
        'eyes' => 'hearts',
        'eyebrows' => 'raisedExcited',
        'mouth' => 'tongue',
        'glasses' => 'round',
        'glassesColor' => '#8b5cf6',
        'hat' => 'crown',
        'hatColor' => '#ff488e',
        'clothes' => 'graphicShirt',
        'clothesColor' => '#65c9ff',
        'shirtPicture' => 'pizza',
        'decorations' => ['sparkles', 'rainbow'],
        'background' => '#fff3b0',
        ...$overrides,
    ];
}

test('the avatar page lists the choices for each part', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('avatar.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Avatar')
            ->has('options.hair')
            ->has('options.decorations', 6)
            ->where('options.hat.0', ['key' => 'none', 'name' => 'No hat']));
});

test('a user can save an avatar', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('avatar.edit'))
        ->patch(route('avatar.update'), avatarChoices())
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('avatar.edit'));

    expect($user->refresh()->avatar)->toBe(avatarChoices());
});

test('a user can save an avatar with no decorations', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('avatar.update'), avatarChoices(['decorations' => []]))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->avatar['decorations'])->toBe([]);
});

test('choices that are not offered are rejected', function (string $part, mixed $value) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('avatar.update'), avatarChoices([$part => $value]))
        ->assertSessionHasErrors();

    expect($user->refresh()->getRawOriginal('avatar'))->toBeNull();
})->with([
    'a beard as hair' => ['hair', 'beardMajestic'],
    'a sad mouth' => ['mouth', 'vomit'],
    'a color that is not on the list' => ['background', '#123456'],
    'an unknown decoration' => ['decorations', ['sparkles', 'skull']],
    'the same decoration twice' => ['decorations', ['hearts', 'hearts']],
]);

test('a user who has not made an avatar gets a full one that stays the same', function () {
    $user = User::factory()->create();

    $avatar = $user->avatar;

    expect(array_keys($avatar))->toBe(array_keys(avatarChoices()))
        ->and($avatar['glasses'])->toBe('none')
        ->and($avatar['hat'])->toBe('none')
        ->and($avatar['decorations'])->toBe([])
        ->and($user->fresh()->avatar)->toBe($avatar);
});

test('a saved choice that is no longer offered is replaced', function () {
    $user = User::factory()->create(['avatar' => avatarChoices(['hat' => 'tophat', 'decorations' => ['stars', 'confetti']])]);

    $avatar = $user->refresh()->avatar;

    expect($avatar['hat'])->toBe(Avatars::complete($user->id, null)['hat'])
        ->and($avatar['decorations'])->toBe(['stars'])
        ->and($avatar['hair'])->toBe('bun');
});

test('every page carries the avatar', function () {
    $user = User::factory()->create(['avatar' => avatarChoices()]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.avatar', avatarChoices()));
});
