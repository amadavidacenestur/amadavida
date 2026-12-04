<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentScheduleMail;
use App\Notifications\FirstContactReceived;
use App\Notifications\PlatformPush;
use App\Services\PlatformNotices;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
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

    $this->actingAs($professional)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page->where('notifications.data', []));
    $this->patch(route('notifications.open', $entry->id))->assertNotFound();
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

    config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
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

test('appointment updates notify the assigned professional and assistants', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create();
    $appointment = Appointment::query()->create([
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'created_by' => $client->id,
        'starts_at' => '2026-12-04 14:00:00',
        'ends_at' => '2026-12-04 15:00:00',
        'status' => Appointment::REGISTERED,
    ]);
    expect($professional->unreadNotifications()->sole()->type)->toBe(AppointmentActivity::CREATED);
    expect($assistant->unreadNotifications()->sole()->type)->toBe(AppointmentActivity::CREATED);
    $professional->unreadNotifications()->update(['read_at' => now()]);
    $this->travel(1)->seconds();
    $appointment->update(['status' => Appointment::CONFIRMED]);
    $appointment->update(['reason' => 'Motivo ficticio']);
    $entry = $professional->unreadNotifications()->sole();
    expect($entry->type)->toBe(AppointmentConfirmed::TYPE)
        ->and($entry->data)->toBe(['appointment_id' => $appointment->id])
        ->and($client->notifications()->count())->toBe(2);
    $this->actingAs($other)->patch(route('notifications.open', $entry->id))->assertNotFound();
    $this->actingAs($professional)->get(route('notifications.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadNotificationCount', 1)
            ->where('notifications.data.0.title', 'Cita confirmada en tu agenda'));
    $this->patch(route('notifications.open', $entry->id))
        ->assertRedirect(route('agenda.showInternalAppointment', $appointment));
    expect($professional->unreadNotifications()->count())->toBe(0);
    $confirmation = $assistant->notifications()->where('type', AppointmentConfirmed::TYPE)->sole();
    $this->actingAs($assistant)->patch(route('notifications.open', $confirmation->id))
        ->assertRedirect(route('agenda.showInternalAppointment', $appointment));
    $clientConfirmation = $client->notifications()->where('type', AppointmentConfirmed::TYPE)->sole();
    $this->actingAs($client)->patch(route('notifications.open', $clientConfirmation->id))
        ->assertRedirect(route('agenda.showAppointment', $appointment));
});

test('web push carries a refresh signal for its recipient without operation details', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    expect((new PlatformPush)->toWebPush($assistant)->toArray())->toBe([
        'title' => 'Amada Vida',
        'body' => 'Tienes una nueva notificación en la plataforma.',
        'data' => ['type' => 'platform-update', 'recipient' => $assistant->id],
    ]);
});

test('every verified role can activate push from its dashboard', function (UserRole $role) {
    config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    $user = User::factory()->create(['role' => $role]);
    $endpoint = 'https://fcm.googleapis.com/fcm/send/dashboard-device';

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('pushDevice.publicKey', 'test-public')
        ->where('pushDevice.subscribedDevices', []));

    $this->post(route('notifications.subscribe'), [
        'endpoint' => $endpoint,
        'keys' => ['p256dh' => 'B'.str_repeat('a', 86), 'auth' => str_repeat('a', 22)],
        'from_dashboard' => true,
    ])->assertRedirect(route('dashboard'));

    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('pushDevice.subscribedDevices', [hash('sha256', $endpoint)]));
    $this->delete(route('notifications.unsubscribe'), ['endpoint' => $endpoint])->assertRedirect(route('notifications.settings'));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('pushDevice.subscribedDevices', []));
})->with(UserRole::cases());

test('a verified user can queue a generic push test only with a registered device and valid VAPID subject', function () {
    Notification::fake();
    $user = User::factory()->create(['role' => UserRole::Applicant]);
    $this->actingAs($user);
    config(['app.url' => 'http://localhost', 'webpush.vapid.subject' => null,
        'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    expect(PlatformPush::configured())->toBeFalse();
    config(['app.url' => 'https://example.test']);
    expect(PlatformPush::configured())->toBeTrue();

    $this->post(route('notifications.testPush'))->assertSessionHasErrors('pushTest');
    Notification::assertNothingSent();

    $user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/test-device');
    $this->post(route('notifications.testPush'))->assertRedirect(route('notifications.settings'));
    Notification::assertSentTo($user, PlatformPush::class,
        fn (PlatformPush $notice): bool => $notice->test && $notice->shouldSend($user));
});

test('scheduling and rescheduling dispatch inbox, email and push for each affected account', function () {
    Notification::fake();
    config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create();
    $other = User::factory()->create(['role' => UserRole::Professional]);
    foreach ([$assistant, $professional, $client, $other] as $user) {
        $user->updatePushSubscription('https://fcm.googleapis.com/fcm/send/test-'.$user->id);
    }

    $appointment = Appointment::query()->create([
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'created_by' => $assistant->id,
        'starts_at' => '2026-12-04 14:00:00',
        'ends_at' => '2026-12-04 15:00:00',
        'status' => Appointment::CONFIRMED,
        'reason' => 'Motivo reservado',
    ]);
    $previous = Carbon::parse($appointment->starts_at)->toImmutable();
    $appointment->update(['starts_at' => '2026-12-05 14:00:00']);
    PlatformNotices::appointment($appointment, AppointmentActivity::RESCHEDULED, $previous);

    foreach ([$assistant, $professional, $client] as $user) {
        Notification::assertSentTo($user, AppointmentConfirmed::class);
        Notification::assertSentTo($user, AppointmentActivity::class,
            fn (AppointmentActivity $notice): bool => $notice->databaseType($user) === AppointmentActivity::RESCHEDULED);
        Notification::assertSentToTimes($user, PlatformPush::class, 2);
        Notification::assertSentTo($user, AppointmentScheduleMail::class,
            fn (AppointmentScheduleMail $mail): bool => $mail->event === AppointmentConfirmed::TYPE);
        Notification::assertSentTo($user, AppointmentScheduleMail::class, function (AppointmentScheduleMail $mail) use ($user): bool {
            return $mail->event === AppointmentActivity::RESCHEDULED
                && in_array('Horario anterior: viernes 4 de diciembre de 2026 a las 09:00 (hora de Quito).', $mail->toMail($user)->introLines, true)
                && ! str_contains(implode(' ', $mail->toMail($user)->introLines), 'Motivo reservado');
        });
    }

    Notification::assertNotSentTo($other, PlatformPush::class);
    Notification::assertNotSentTo($other, AppointmentScheduleMail::class);
});
