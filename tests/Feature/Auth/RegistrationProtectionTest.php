<?php

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

function registrationData(array $overrides = []): array
{
    return [
        'name' => 'Test User',
        'email' => fake()->unique()->safeEmail(),
        'password' => 'password',
        'password_confirmation' => 'password',
        ...$overrides,
    ];
}

test('registration is limited to five attempts per hour from one address', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->post(route('register.store'), registrationData());
        auth()->logout();
    }

    $this->post(route('register.store'), registrationData())
        ->assertSessionHasErrors('email');

    expect(User::count())->toBe(5);
});

test('registration requires the bot check when Turnstile is configured', function () {
    config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);

    $this->post(route('register.store'), registrationData())
        ->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();
});

test('registration fails when Cloudflare rejects the bot check', function () {
    config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false])]);

    $this->post(route('register.store'), registrationData(['cf-turnstile-response' => 'bad-token']))
        ->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();
});

test('registration succeeds when Cloudflare accepts the bot check', function () {
    config(['services.turnstile.site_key' => 'site', 'services.turnstile.secret_key' => 'secret']);
    Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

    $this->post(route('register.store'), registrationData(['cf-turnstile-response' => 'good-token']));

    $this->assertAuthenticated();
});

test('unverified accounts older than three days are pruned', function () {
    $old = User::factory()->unverified()->create(['created_at' => now()->subDays(4)]);
    $recent = User::factory()->unverified()->create();
    $verified = User::factory()->create(['created_at' => now()->subDays(30)]);

    $this->artisan('model:prune', ['--model' => User::class]);

    expect(User::find($old->id))->toBeNull()
        ->and(User::find($recent->id))->not->toBeNull()
        ->and(User::find($verified->id))->not->toBeNull();
});

test('registration is rejected when the hidden website field is filled in', function () {
    $this->post(route('register.store'), registrationData(['website' => 'https://spam.example']))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('registration succeeds when the hidden website field is empty', function () {
    $this->post(route('register.store'), registrationData(['website' => '']));

    $this->assertAuthenticated();
});
