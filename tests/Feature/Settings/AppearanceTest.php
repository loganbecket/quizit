<?php

use App\Models\User;
use App\Support\Themes;
use Inertia\Testing\AssertableInertia as Assert;

test('the appearance page lists the themes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Appearance')
            ->has('themes.presets', 9)
            ->has('themes.swatches', 16)
            ->where('themes.presets.0.key', 'classic')
            ->where('theme', []));
});

test('a user can choose a theme', function (string $theme) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('appearance.edit'))
        ->patch(route('appearance.update'), ['theme' => $theme])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('appearance.edit'));

    expect($user->refresh()->theme)->toBe($theme);
})->with(['ocean', 'rose', 'classic']);

test('an unknown theme is rejected', function () {
    $user = User::factory()->create(['theme' => 'ocean']);

    $this->actingAs($user)
        ->patch(route('appearance.update'), ['theme' => 'neon'])
        ->assertSessionHasErrors('theme');

    expect($user->refresh()->theme)->toBe('ocean');
});

test('every page carries the chosen theme colors', function () {
    $user = User::factory()->create(['theme' => 'forest']);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertInertia(fn (Assert $page) => $page
        ->where('theme', Themes::variables('forest')));

    // The first page load sets them on the root element, so the page never flashes Classic.
    $response->assertSee('--t-primary: '.Themes::variables('forest')['--t-primary'], false);
});

test('every theme defines the same colors for light and dark mode', function () {
    $keys = array_values(array_diff(Themes::keys(), [Themes::DEFAULT]));

    expect(Themes::variables(Themes::DEFAULT))->toBe([]);

    foreach ($keys as $key) {
        $variables = Themes::variables($key);

        expect($variables)->toHaveCount(40);

        foreach ($variables as $property => $color) {
            expect($property)->toStartWith('--t-')
                ->and($color)->toMatch('/^oklch\([\d.]+ [\d.]+ [\d.]+\)$/');
        }
    }
});

test('the appearance page lists the background designs', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('designs', 8)
            ->where('designs.0', ['key' => 'none', 'name' => 'None']));
});

test('a user can choose a background design without changing the theme', function () {
    $user = User::factory()->create(['theme' => 'rose']);

    $this->actingAs($user)
        ->from(route('appearance.edit'))
        ->patch(route('appearance.update'), ['background_design' => 'stars'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('appearance.edit'));

    $user->refresh();

    expect($user->background_design)->toBe('stars')
        ->and($user->theme)->toBe('rose');
});

test('an unknown background design is rejected', function () {
    $user = User::factory()->create(['background_design' => 'hearts']);

    $this->actingAs($user)
        ->patch(route('appearance.update'), ['background_design' => 'skulls'])
        ->assertSessionHasErrors('background_design');

    expect($user->refresh()->background_design)->toBe('hearts');
});

test('saving appearance needs a theme or a background design', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('appearance.update'), [])
        ->assertSessionHasErrors(['theme', 'background_design']);
});

test('every page carries the background design', function () {
    $user = User::factory()->create(['background_design' => 'waves']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.background_design', 'waves'));
});
