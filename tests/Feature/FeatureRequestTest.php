<?php

use App\Models\User;
use App\Notifications\FeatureRequestNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

test('a request is emailed to the owner with a reply-to of the sender', function () {
    Notification::fake();
    config(['services.feature_requests.to' => 'owner@example.com']);
    $user = User::factory()->create(['name' => 'Coco', 'email' => 'coco@example.com']);

    $this->actingAs($user)
        ->from(route('sets.create'))
        ->post(route('requests.store'), ['request' => "Let me star cards.\n\nThen test only starred ones.", 'page' => route('sets.create')])
        ->assertRedirect(route('sets.create'))
        ->assertSessionHasNoErrors();

    Notification::assertSentTo(
        new AnonymousNotifiable,
        FeatureRequestNotification::class,
        function (FeatureRequestNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes['mail'] === 'owner@example.com'
                && $mail->replyTo === [['coco@example.com', 'Coco']]
                && str_contains($mail->subject, 'Coco')
                && in_array('Let me star cards.', $mail->introLines, true)
                && in_array('Then test only starred ones.', $mail->introLines, true)
                && in_array('They were on this page: '.route('sets.create'), $mail->introLines, true);
        },
    );
});

test('a request needs some text', function () {
    Notification::fake();

    $this->actingAs(User::factory()->create())
        ->post(route('requests.store'), ['request' => ''])
        ->assertSessionHasErrors('request');

    Notification::assertNothingSent();
});

test('requests are limited to five an hour', function () {
    Notification::fake();
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->post(route('requests.store'), ['request' => "Idea number {$i}"])->assertRedirect();
    }

    $this->post(route('requests.store'), ['request' => 'One more idea'])->assertTooManyRequests();
    Notification::assertCount(5);
});

test('guests cannot send requests', function () {
    $this->post(route('requests.store'), ['request' => 'Hello there'])->assertRedirect(route('login'));
});
