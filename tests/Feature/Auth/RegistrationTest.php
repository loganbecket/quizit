<?php

use App\Models\Invitation;
use App\Models\User;
use App\Notifications\InvitationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

function register(array $overrides = []): TestResponse
{
    return test()->post(route('register.store'), [
        'name' => 'Test User',
        'password' => 'password',
        'password_confirmation' => 'password',
        ...$overrides,
    ]);
}

test('registration screen without an invitation shows the invite only message', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/Register')->where('invitation', null));
});

test('registration screen with a valid invitation shows the invited email', function () {
    [, $token] = Invitation::createFor('Guest@Example.com');

    $this->get(route('register', ['invitation' => $token]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('invitation.email', 'guest@example.com')
            ->where('invitation.token', $token));
});

test('registration without an invitation is rejected', function () {
    register(['email' => 'test@example.com'])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

test('invited people can register and start out verified', function () {
    Notification::fake();
    [$invitation, $token] = Invitation::createFor('guest@example.com');

    register(['invitation' => $token, 'email' => 'someone-else@example.com'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    $user = User::sole();
    expect($user->email)->toBe('guest@example.com')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($invitation->fresh()->accepted_at)->not->toBeNull();
    Notification::assertNotSentTo($user, VerifyEmail::class);
});

test('an invitation works only once', function () {
    [, $token] = Invitation::createFor('guest@example.com');

    register(['invitation' => $token]);
    auth()->logout();

    register(['invitation' => $token])->assertSessionHasErrors('email');
    expect(User::count())->toBe(1);
});

test('an expired invitation is rejected', function () {
    [$invitation, $token] = Invitation::createFor('guest@example.com');
    $invitation->forceFill(['expires_at' => now()->subMinute()])->save();

    register(['invitation' => $token])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('a new invitation replaces an unused earlier one', function () {
    [, $oldToken] = Invitation::createFor('guest@example.com');
    [, $newToken] = Invitation::createFor('guest@example.com');

    register(['invitation' => $oldToken])->assertSessionHasErrors('email');
    register(['invitation' => $newToken]);

    $this->assertAuthenticated();
});

test('registration is limited to five attempts per hour from one address', function () {
    for ($i = 0; $i < 5; $i++) {
        register(['invitation' => 'wrong']);
    }

    [, $token] = Invitation::createFor('guest@example.com');

    register(['invitation' => $token])->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('the invite command emails an invitation link', function () {
    Notification::fake();

    $this->artisan('invite', ['email' => 'Guest@Example.com'])->assertSuccessful();

    expect(Invitation::sole()->email)->toBe('guest@example.com');
    Notification::assertSentTo(
        new AnonymousNotifiable,
        InvitationNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'guest@example.com',
    );
});

test('the invite command refuses addresses that already have an account', function () {
    Notification::fake();
    User::factory()->create(['email' => 'member@example.com']);

    $this->artisan('invite', ['email' => 'Member@Example.com'])->assertFailed();

    expect(Invitation::count())->toBe(0);
    Notification::assertNothingSent();
});

test('the invite command refuses invalid addresses', function () {
    $this->artisan('invite', ['email' => 'not-an-email'])->assertFailed();

    expect(Invitation::count())->toBe(0);
});
