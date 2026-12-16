<?php

use App\Enums\UserRole;
use App\Models\Consent;
use App\Models\User;
use App\Notifications\ConsentAssigned;
use App\Notifications\ConsentAssignmentMail;
use App\Notifications\ConsentSubmissionMail;
use App\Notifications\ConsentSubmitted;
use App\Notifications\PlatformPush;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('the assigned professional and authorized client can exchange the official consent privately', function () {
    Storage::fake('local');
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $other = User::factory()->create();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);

    $this->actingAs($professional)->post(route('consents.store'), [
        'client_id' => $other->id, 'template' => Consent::ADULT,
    ])->assertNotFound();

    $this->postJson(route('consents.store'), [
        'client_id' => $client->id, 'template' => Consent::CHILD_ADOLESCENT, 'patient_name' => 'Menor ficticio',
    ])->assertUnprocessable()->assertJsonValidationErrors('representative_confirmed');

    $this->post(route('consents.store'), [
        'client_id' => $client->id, 'template' => Consent::CHILD_ADOLESCENT,
        'patient_name' => 'Menor ficticio', 'representative_confirmed' => true,
    ])->assertRedirect(route('consents.index'));

    $consent = Consent::query()->sole();
    $notice = $client->notifications()->where('type', ConsentAssigned::TYPE)->sole();
    $this->actingAs($client)->patch(route('notifications.open', $notice->id))
        ->assertRedirect(route('consents.show', $consent));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('clientDashboard.pendingConsents', 1));

    $this->actingAs($other)->get(route('consents.template', $consent))->assertNotFound();
    $this->actingAs($assistant)->get(route('consents.index'))->assertForbidden();
    $this->actingAs($client)->get(route('consents.template', $consent))->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeaderMissing('Content-Disposition');
    $download = route('consents.template', ['consent' => $consent, 'download' => 1]);
    $this->get($download)->assertDownload('consentimiento-informado.pdf');
    $this->actingAs($other)->get($download)->assertNotFound();
    $this->actingAs($client);
    $this->get(route('consents.signed', $consent))->assertNotFound();

    $delivery = ['signature_type' => 'handwritten', 'signers' => 'Representante de prueba'];
    $invalid = tmpfile();
    fwrite($invalid, 'plain text');
    $this->postJson(route('consents.submit', $consent), $delivery + [
        'document' => new UploadedFile(stream_get_meta_data($invalid)['uri'], 'invalid.pdf', test: true),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');
    fclose($invalid);

    $this->post(route('consents.submit', $consent), $delivery + [
        'document' => UploadedFile::fake()->createWithContent('signed.pdf', "%PDF-1.4\n"),
    ])->assertRedirect(route('consents.index'));
    Storage::disk('local')->assertExists($consent->refresh()->signed_path);

    $this->actingAs($professional)->get(route('consents.index'))->assertInertia(fn (Assert $page) => $page
        ->where('consents.0.patient', 'Menor ficticio')
        ->where('consents.0.version', 'v1')
        ->where('consents.0.signers', 'Representante de prueba')->missing('consents.0.signed_path'));
    $this->get(route('consents.signed', $consent))->assertDownload('consentimiento-firmado.pdf');
    $notice = $professional->notifications()->where('type', ConsentSubmitted::TYPE)->sole();
    $this->patch(route('notifications.open', $notice->id))->assertRedirect(route('consents.show', $consent));
    $this->get(route('consents.preview', $consent))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=consentimiento-firmado.pdf');
    $this->actingAs($client)->get(route('consents.preview', $consent))->assertOk();
    $this->actingAs($assistant)->get(route('consents.preview', $consent))->assertForbidden();
    $this->actingAs($other)->get(route('consents.preview', $consent))->assertNotFound();
    $this->actingAs($other)->get(route('consents.signed', $consent))->assertNotFound();
});

test('assigning a consent queues mail and push for the recipient', function () {
    Notification::fake();
    config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $recipient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $recipient->updatePushSubscription('https://fcm.googleapis.com/fcm/send/review-device');

    $this->actingAs($professional)->post(route('consents.store'), [
        'client_id' => $recipient->id, 'template' => Consent::ADULT,
    ])->assertRedirect(route('consents.index'));

    Notification::assertSentTo($recipient, ConsentAssigned::class);
    Notification::assertSentTo($recipient, ConsentAssignmentMail::class);
    Notification::assertSentTo($recipient, PlatformPush::class);
    Notification::assertNothingSentTo($professional);
});

test('submission notifies only the currently assigned professional and rejects duplicate deliveries', function () {
    Notification::fake();
    Storage::fake('local');
    config(['webpush.vapid.subject' => 'mailto:push@example.test', 'webpush.vapid.public_key' => 'test-public', 'webpush.vapid.private_key' => 'test-private']);
    $original = User::factory()->create(['role' => UserRole::Professional]);
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $professional->updatePushSubscription('https://fcm.googleapis.com/fcm/send/consent-review');
    $consent = Consent::query()->create([
        'client_id' => $client->id, 'assigned_by' => $original->id,
        'template' => Consent::ADULT, 'version' => Consent::TEMPLATE_VERSION, 'patient_name' => $client->name,
    ]);

    $this->actingAs($client)->post(route('consents.submit', $consent), [
        'signature_type' => 'electronic',
        'document' => UploadedFile::fake()->createWithContent('signed.pdf', "%PDF-1.4\n"),
    ])->assertRedirect(route('consents.index'));
    $this->postJson(route('consents.submit', $consent), [
        'signature_type' => 'electronic',
        'document' => UploadedFile::fake()->createWithContent('duplicate.pdf', "%PDF-1.4\n"),
    ])->assertUnprocessable()->assertJsonValidationErrors('document');

    Notification::assertSentToTimes($professional, ConsentSubmitted::class, 1);
    Notification::assertSentToTimes($professional, ConsentSubmissionMail::class, 1);
    Notification::assertSentToTimes($professional, PlatformPush::class, 1);
    Notification::assertNothingSentTo($original);
    expect(Storage::disk('local')->allFiles('signed-consents'))->toHaveCount(1);
});

test('the assigned professional can request a correction without overwriting the previous delivery', function () {
    Notification::fake();
    Storage::fake('local');
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $original = Consent::query()->create([
        'client_id' => $client->id, 'assigned_by' => $professional->id,
        'template' => Consent::ADULT, 'version' => Consent::TEMPLATE_VERSION, 'patient_name' => $client->name,
    ]);
    $this->actingAs($client)->post(route('consents.submit', $original), [
        'signature_type' => 'electronic',
        'document' => UploadedFile::fake()->createWithContent('signed.pdf', "%PDF-1.4\n"),
    ])->assertRedirect(route('consents.index'));
    $route = route('consents.requestAgain', $original);
    $this->postJson($route, ['instructions' => 'Revisar la firma'])->assertForbidden();
    $this->actingAs($professional)->postJson($route)->assertUnprocessable()->assertJsonValidationErrors('instructions');
    $this->post($route, ['instructions' => 'Revisar la firma'])->assertRedirect();
    $next = Consent::query()->where('series_id', $original->id)->sole();
    Notification::assertSentTo($client, ConsentAssigned::class);
    $this->postJson($route, ['instructions' => 'Otra solicitud'])->assertUnprocessable()->assertJsonValidationErrors('instructions');

    $this->actingAs($client)->get(route('consents.show', $next))->assertInertia(fn (Assert $page) => $page
        ->component('ConsentDetails')->where('current', true)->has('history', 2)
        ->where('history.0.assignedBy', $professional->name)
        ->where('history.0.instructions', 'Revisar la firma')
        ->where('history.0.submittedAt', null)
        ->where('history.1.id', $original->id)
        ->where('history.1.submittedBy', $client->name));
    $this->get(route('consents.signed', $original))->assertDownload('consentimiento-firmado.pdf');
});

test('only the assigned professional can mark the current delivered consent as reviewed once', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $other = User::factory()->create(['role' => UserRole::Professional]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $consent = Consent::query()->create([
        'client_id' => $client->id, 'assigned_by' => $professional->id,
        'template' => Consent::ADULT, 'version' => Consent::TEMPLATE_VERSION, 'patient_name' => $client->name,
    ]);
    $url = route('consents.review', $consent);
    $this->actingAs($client)->patchJson($url)->assertForbidden();
    $this->actingAs($other)->patchJson($url)->assertNotFound();
    $this->actingAs($professional)->patchJson($url)->assertUnprocessable()->assertJsonValidationErrors('review');

    $consent->forceFill(['submitted_by' => $client->id, 'submitted_at' => now()])->save();
    $this->patch($url)->assertRedirect(route('consents.show', $consent));
    $this->patch($url)->assertRedirect(route('consents.show', $consent));
    $notice = $client->notifications()->where('type', ConsentAssigned::REVIEWED)->sole();
    $this->actingAs($client)->patch(route('notifications.open', $notice->id))->assertRedirect(route('consents.show', $consent));
    $this->get(route('consents.show', $consent))->assertInertia(fn (Assert $page) => $page
        ->where('history.0.reviewedBy', $professional->name)
        ->where('history.0.reviewedAt', $consent->refresh()->reviewed_at?->toISOString()));
});
