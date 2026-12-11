<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 14:00', 'UTC'));
    Storage::fake('local');
});

function transferAppointment(User $client, User $professional, ?string $expires = '2026-12-02 02:00'): Appointment
{
    return Appointment::query()->create([
        'client_id' => $client->id,
        'professional_id' => $professional->id,
        'created_by' => $client->id,
        'starts_at' => '2026-12-03 15:00:00',
        'ends_at' => '2026-12-03 16:00:00',
        'status' => $expires === null ? Appointment::REGISTERED : Appointment::HELD,
        'held_until' => $expires,
    ]);
}

function transferDetails(UploadedFile $receipt): array
{
    return ['bank' => 'Banco ficticio', 'paid_on' => '2026-12-01', 'voucher' => '0007', 'receipt' => $receipt];
}

function transferReceipt(int $size = 256): UploadedFile
{
    $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aB7sAAAAASUVORK5CYII=');

    return UploadedFile::fake()->createWithContent('comprobante.png', str_pad($image, $size, "\0"));
}

test('the client can register a 5 MB receipt without confirming the appointment', function () {
    $client = User::factory()->create();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $appointment = transferAppointment($client, $professional);
    $store = route('agenda.storeTransfer', $appointment);
    $download = route('agenda.previewReceipt', $appointment);

    $list = route('agenda.appointments');
    $this->actingAs($client)->from($list)
        ->post(route('agenda.storeTransfer', ['appointment' => $appointment, 'from' => 'appointment-list']), transferDetails(transferReceipt(5 * 1024 * 1024)))
        ->assertRedirect($list);
    $entry = $appointment->transfer()->sole();
    expect($entry->submitted_by)->toBe($client->id)
        ->and($entry->voucher)->toBe('0007')
        ->and($appointment->fresh()?->status)->toBe(Appointment::HELD)
        ->and($appointment->fresh()?->held_until)->toBe($appointment->held_until);
    Storage::disk('local')->assertExists($entry->receipt_path);

    $this->get(route('agenda.appointments'))->assertInertia(fn (Assert $page) => $page
        ->where('appointments.0.has_transfer', true)
        ->where('appointments.0.has_receipt', true)
        ->where('appointments.0.receipt_is_pdf', false)
        ->where('appointments.0.paypal_in_progress', false)
        ->where('appointments.0.status', Appointment::HELD)
        ->missing('appointments.0.transfer'));

    $paymentDetails = route('agenda.transferDetails', $appointment);
    $this->getJson($paymentDetails)->assertForbidden();
    $this->get($download)->assertOk()->assertHeader('Content-Disposition', 'inline; filename=comprobante.png')->assertHeader('Content-Type', 'image/png');
    $this->actingAs(User::factory()->create())->get($download)->assertNotFound();
    $this->post($store, transferDetails(transferReceipt()))->assertNotFound();
    $this->actingAs($professional)->get($download)->assertForbidden();
    $this->getJson($paymentDetails)->assertForbidden();
    $notice = $assistant->unreadNotifications()->where('type', AppointmentActivity::TRANSFER_RECEIVED)->sole();
    expect($notice->data)->toBe(['record_id' => $appointment->id]);
    $this->actingAs($assistant)->patch(route('notifications.open', $notice->id))
        ->assertRedirect(route('agenda.showInternalAppointment', ['appointment' => $appointment, 'from' => 'payments']));
    $this->get($download)->assertOk();
    $this->getJson($paymentDetails)->assertExactJson([
        'bank' => 'Banco ficticio',
        'paid_on' => '2026-12-01',
        'voucher' => '0007',
    ])->assertHeader('Cache-Control', 'no-store, private');
    $this->get(route('agenda.showInternalAppointment', $appointment))->assertInertia(fn (Assert $page) => $page
        ->where('creationSource', 'applicant')
        ->where('creationActorName', $client->name)
        ->where('createdAt', '2026-12-01T09:00')
        ->where('paymentRegistration.actor', 'applicant')
        ->where('paymentRegistration.method', 'transfer')
        ->where('paymentConfirmation', null)
        ->where('appointment.transfer.bank', 'Banco ficticio')
        ->where('appointment.transfer.voucher', '0007')
        ->missing('appointment.transfer.receipt_path'));

    $this->post($store, transferDetails(transferReceipt()))->assertSessionHasErrors(['receipt']);
    expect(Storage::disk('local')->allFiles('appointment-transfers'))->toBe([$entry->receipt_path]);

    $this->patch(route('agenda.verifyPayment', $appointment), ['voucher' => 'DIFERENTE'])->assertRedirect();
    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'status' => Appointment::CONFIRMED,
        'payment_reference' => '0007',
        'payment_verified_by' => $assistant->id,
    ]);
});

test('the assistant can submit proof for a registered appointment but expired holds cannot receive proof', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $registered = transferAppointment($client, $professional, null);
    $expired = transferAppointment($client, $professional, '2026-12-01 14:00:00');

    $this->actingAs($assistant)
        ->post(route('agenda.storeTransfer', $registered), transferDetails(transferReceipt()))
        ->assertRedirect(route('agenda.showInternalAppointment', $registered));
    expect($registered->transfer()->sole()->submitted_by)->toBe($assistant->id)
        ->and($registered->fresh()?->status)->toBe(Appointment::REGISTERED);

    $this->post(route('agenda.storeTransfer', $expired), transferDetails(transferReceipt()))
        ->assertSessionHasErrors(['receipt']);
    expect($expired->transfer()->exists())->toBeFalse();
});

test('receipt validation rejects the first byte over the limit and a disguised file', function () {
    $client = User::factory()->create();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $appointment = transferAppointment($client, $professional);
    $url = route('agenda.storeTransfer', $appointment);

    $this->actingAs($client)->post($url, transferDetails(transferReceipt(5 * 1024 * 1024 + 1)))
        ->assertSessionHasErrors(['receipt' => 'El comprobante debe pesar hasta 5 MB.']);
    $file = tmpfile();
    expect($file)->toBeResource();
    fwrite($file, 'contenido de texto');
    $disguised = new UploadedFile(stream_get_meta_data($file)['uri'], 'comprobante.png', 'image/png', UPLOAD_ERR_OK, true);
    $this->post($url, transferDetails($disguised))->assertSessionHasErrors(['receipt']);
    expect($appointment->transfer()->exists())->toBeFalse();
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

test('only the assistant can register and confirm a transfer together without accepting future payment dates', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    $professional = User::factory()->create(['role' => UserRole::Professional]);
    $appointment = transferAppointment($client, $professional);
    $url = route('agenda.storeTransfer', $appointment);

    $this->actingAs($client)->post($url, [
        ...transferDetails(transferReceipt()),
        'confirm_payment' => true,
    ])->assertForbidden();

    $this->actingAs($assistant)->post($url, [
        ...transferDetails(transferReceipt()),
        'confirm_payment' => true,
        'paid_on' => '2026-12-02',
    ])->assertSessionHasErrors(['paid_on']);
    expect($appointment->transfer()->exists())->toBeFalse();

    $this->post($url, [
        ...transferDetails(transferReceipt()),
        'confirm_payment' => true,
    ])->assertRedirect(route('agenda.showInternalAppointment', $appointment));

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id,
        'status' => Appointment::CONFIRMED,
        'payment_reference' => '0007',
        'payment_verified_by' => $assistant->id,
    ]);
    $this->get(route('agenda.showInternalAppointment', $appointment))->assertInertia(fn (Assert $page) => $page
        ->where('paymentRegistration.actor', 'assistant')
        ->where('paymentConfirmation.actor', 'assistant')
        ->where('paymentConfirmation.method', 'transfer'));
    $receipt = $appointment->transfer()->sole()->receipt_path;
    Storage::disk('local')->assertExists($receipt);
});
