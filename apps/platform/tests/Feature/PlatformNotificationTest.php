<?php

use App\Enums\UserRole;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\FirstContactReceived;
use Inertia\Testing\AssertableInertia as Assert;

test('first contact stores private unread notifications only for verified assistants', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $otherAssistant = User::factory()->create(['role' => UserRole::Assistant]);
    $unverified = User::factory()->unverified()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);

    $this->post(route('intake.store'), [
        'name' => 'Persona ficticia',
        'email' => 'consulta@example.test',
        'whatsapp' => '098 765 4321',
        'reason' => 'Motivo que solo debe estar en el detalle',
        'accepts_data_use' => true,
        'data_use_notice_version' => '1',
    ])->assertRedirect(route('intake.create'));

    $intake = IntakeRequest::query()->sole();
    $entry = $assistant->unreadNotifications()->sole();
    expect($entry->type)->toBe(FirstContactReceived::TYPE)
        ->and($entry->data)->toBe(['intake_request_id' => $intake->id]);
    expect($otherAssistant->unreadNotifications()->count())->toBe(1)
        ->and($professional->notifications()->count())->toBe(0)
        ->and($unverified->notifications()->count())->toBe(0);

    $this->actingAs($professional)->get(route('notifications.index'))->assertForbidden();
    $this->actingAs($otherAssistant)->patch(route('notifications.open', $entry->id))->assertNotFound();
    $this->actingAs($assistant)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->component('Notifications')
            ->where('unreadNotificationCount', 1)
            ->where('notifications.data.0.title', 'Nueva solicitud de primer contacto')
            ->missing('notifications.data.0.reason'));
    $this->patch(route('notifications.open', $entry->id))->assertRedirect(route('intake.show', $intake));
    expect($entry->fresh()?->read_at)->not->toBeNull();

    $this->actingAs($otherAssistant)->patch(route('notifications.readAll'))->assertRedirect(route('notifications.index'));
    expect($otherAssistant->unreadNotifications()->count())->toBe(0);
});

test('an assistant can manage push subscriptions for their own device', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $endpoint = 'https://fcm.googleapis.com/fcm/send/fictitious-device';
    $subscription = [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'B'.str_repeat('a', 86), 'auth' => str_repeat('a', 22)],
    ];

    config(['webpush.vapid.public_key' => null, 'webpush.vapid.private_key' => null]);

    $this->actingAs($assistant)->postJson(route('notifications.subscribe'), $subscription)
        ->assertServiceUnavailable();

    config(['webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    $this->postJson(route('notifications.subscribe'), [
        ...$subscription,
        'endpoint' => 'https://example.test/device',
    ])->assertUnprocessable()->assertJsonValidationErrors('endpoint');

    $this->post(route('notifications.subscribe'), $subscription)->assertRedirect(route('notifications.settings'));
    $this->assertDatabaseHas('push_subscriptions', ['endpoint' => $endpoint, 'subscribable_id' => $assistant->id]);

    $this->get(route('notifications.settings'))->assertInertia(fn (Assert $page) => $page
        ->component('settings/Notifications')->where('subscribedDevices.0', hash('sha256', $endpoint))
        ->where('publicKey', 'test-public')->missing('privateKey'));

    $this->delete(route('notifications.unsubscribe'), ['endpoint' => $endpoint])
        ->assertRedirect(route('notifications.settings'));
    $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $endpoint]);

    $this->post(route('notifications.subscribe'), $subscription)->assertRedirect();
    $this->post(route('logout'))->assertRedirect();
    $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $endpoint]);
});
