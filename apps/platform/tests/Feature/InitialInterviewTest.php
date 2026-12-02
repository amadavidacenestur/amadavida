<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\AccountInvitation;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-02 14:00:00', 'UTC'));
});

function interviewRequest(): IntakeRequest
{
    return IntakeRequest::query()->create([
        'name' => 'Persona ficticia',
        'email' => 'entrevista@example.test',
        'whatsapp' => '+593990000000',
        'reason' => 'Motivo ficticio y privado',
        'data_use_accepted_at' => now(),
        'data_use_notice_version' => 'test',
    ]);
}

function interviewProfessional(): User
{
    return User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60,
        'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']]),
    ]]);
}

test('an assistant can reserve an accountless paid interview, which expires and can be booked again', function () {
    config(['appointments.initial_interview_price_usd' => '17.50']);
    Storage::fake('local');
    $intake = interviewRequest();
    $professional = interviewProfessional();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $booking = [
        'intake_request_id' => $intake->id,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
    ];
    $store = route('agenda.storeInternalAppointment');
    $details = route('intake.show', $intake);
    $this->actingAs($assistant)->get(route('agenda.internalAppointments', $booking))
        ->assertInertia(fn (Assert $page) => $page->where('intake.price', '17.50')->where('requesting', true));
    $this->post($store, $booking)->assertRedirect($details);
    $first = Appointment::query()->sole();

    expect($first->client_id)->toBeNull()
        ->and((string) $first->interview_price_usd)->toBe('17.50')
        ->and($first->status)->toBe(Appointment::HELD)
        ->and($first->held_until)->toBe('2026-12-03 02:00:00');
    $this->assertDatabaseCount('users', 2);
    $this->get($details)->assertInertia(fn (Assert $page) => $page->where('interview.id', $first->id));
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->where('requests.data.0.interview.id', $first->id)
        ->where('requests.data.0.interview.receipt', null)
        ->missing('requests.data.0.reason'));
    $this->get(route('agenda.showInternalAppointment', ['appointment' => $first, 'register_payment' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('appointment.is_initial_interview', true)
            ->where('openPaymentForm', true));
    $this->postJson($store, $booking)->assertUnprocessable()->assertJsonValidationErrors('intake_request_id');

    $this->actingAs($professional)->getJson(route('agenda.calendarAppointments', ['month' => '2026-12']))
        ->assertJsonPath('0.name', $intake->name)
        ->assertJsonMissingPath('0.reason');

    $this->travel(12)->hours();
    $this->actingAs($assistant)->get($details)->assertInertia(fn (Assert $page) => $page->where('interview', null));
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->where('requests.data.0.interview', null));
    $this->post($store, $booking)->assertRedirect($details);
    $active = Appointment::query()->blocking()->sole();
    expect($active->id)->not->toBe($first->id);

    Notification::fake();
    $profile = route('intake.createClient', $intake);
    $this->postJson($profile)->assertUnprocessable()->assertJsonValidationErrors('profile');
    $this->post(route('agenda.storeTransfer', ['appointment' => $active, 'from' => 'intake-list']), [
        'bank' => 'Banco de pruebas',
        'paid_on' => '2026-12-02',
        'voucher' => '1234',
        'receipt' => UploadedFile::fake()->create('comprobante.pdf', 8, 'application/pdf'),
    ])->assertRedirect(route('intake.index'));
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('interview.receipt.is_pdf', true)
        ->where('interview.status', Appointment::HELD));
    $this->from($details)->patch(route('agenda.verifyPayment', ['appointment' => $active, 'from' => 'intake-details']))
        ->assertRedirect($details);

    expect($active->refresh()->status)->toBe(Appointment::CONFIRMED);
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->where('requests.data.0.interview.status', Appointment::CONFIRMED));
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('interview.status', Appointment::CONFIRMED)
        ->where('interview.receipt.has_receipt', true));

    $this->post($profile)->assertRedirect($details);
    $client = User::query()->where('email', $intake->email)->sole();
    expect($client->role)->toBe(UserRole::Applicant)
        ->and($client->assigned_professional_id)->toBeNull()
        ->and($active->fresh()?->client_id)->toBe($client->id);
    $this->post($profile)->assertRedirect($details);
    Notification::assertSentToTimes($client, AccountInvitation::class, 1);
    $this->actingAs($professional)->post($profile)->assertForbidden();
});

test('a zero interview tariff confirms the slot without creating a payment or customer account', function () {
    config(['appointments.initial_interview_price_usd' => '0']);
    $intake = interviewRequest();
    $professional = interviewProfessional();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $this->actingAs($assistant)->post(route('agenda.storeInternalAppointment'), [
        'intake_request_id' => $intake->id,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
    ])->assertRedirect(route('intake.show', $intake));

    $interview = Appointment::query()->blocking()->sole();
    expect($interview->status)->toBe(Appointment::CONFIRMED)
        ->and($interview->client_id)->toBeNull()
        ->and($interview->held_until)->toBeNull()
        ->and($interview->payment_verified_at)->toBeNull();
    $this->assertDatabaseCount('appointment_transfers', 0);
    $this->assertDatabaseCount('users', 2);
    $this->postJson(route('agenda.storeInternalAppointment'), [
        'client_id' => User::factory()->create()->id,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
        'reason' => 'Motivo ficticio',
    ])->assertUnprocessable()->assertJsonValidationErrors('starts_at');
});
