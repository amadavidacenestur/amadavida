<?php

use App\Enums\UserRole;
use App\Models\Consent;
use App\Models\User;
use App\Notifications\ConsentAssigned;
use App\Notifications\ConsentAssignmentMail;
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
        ->assertRedirect(route('consents.index', ['consent' => $consent->id]));
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('clientDashboard.pendingConsents', 1));

    $this->actingAs($other)->get(route('consents.template', $consent))->assertNotFound();
    $this->actingAs($assistant)->get(route('consents.index'))->assertForbidden();
    $this->actingAs($client)->get(route('consents.template', $consent))->assertDownload('consentimiento-child-adolescent.pdf');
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
