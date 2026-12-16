<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentScheduleMail;
use App\Notifications\GuestAppointmentConfirmed;
use App\Notifications\IntakeContinuing;
use App\Notifications\IntakeReferred;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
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
    Notification::assertSentToTimes($professional, AppointmentConfirmed::class, 1);
    Notification::assertSentOnDemand(GuestAppointmentConfirmed::class, function ($notice, $channels, AnonymousNotifiable $recipient) use ($intake) {
        return $recipient->routeNotificationFor('mail') === $intake->email
            && $channels === ['mail']
            && in_array('Te esperamos el viernes 4 de diciembre de 2026 a las 09:00 (hora de Quito).', $notice->toMail($recipient)->introLines, true);
    });
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->where('requests.data.0.interview.status', Appointment::CONFIRMED));
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('interview.status', Appointment::CONFIRMED)
        ->where('interview.receipt.has_receipt', true));

    $this->postJson($profile)->assertUnprocessable()->assertJsonValidationErrors('profile');

    $conclude = route('agenda.concludeInterview', $active);
    $outcome = ['outcome' => 'continue', 'note' => 'Nota clínica ficticia reservada'];
    $this->postJson($conclude, $outcome)->assertForbidden();
    $this->actingAs(interviewProfessional())->postJson($conclude, $outcome)->assertNotFound();
    $this->actingAs($professional)->postJson($conclude, $outcome)
        ->assertUnprocessable()->assertJsonValidationErrors('outcome');
    $this->travelTo(CarbonImmutable::parse('2026-12-04 15:00:00', 'UTC'));
    $appointmentDetails = route('agenda.showInternalAppointment', $active);
    $this->get($appointmentDetails)->assertInertia(fn (Assert $page) => $page->where('canConcludeInterview', true));
    $this->postJson(route('agenda.concludeInterview', ['appointment' => $active, 'validate_only' => 1]), $outcome)
        ->assertNoContent();
    expect($active->refresh()->interview_outcome)->toBeNull();
    Notification::assertNotSentTo($assistant, IntakeContinuing::class);
    $this->post($conclude, $outcome)->assertRedirect($appointmentDetails);
    Notification::assertSentToTimes($assistant, IntakeContinuing::class, 1);
    expect(DB::table('appointments')->where('id', $active->id)->value('interview_note'))->not->toContain($outcome['note']);
    $this->get($appointmentDetails)->assertInertia(fn (Assert $page) => $page
        ->where('appointment.reason', $intake->reason)
        ->where('appointment.intake_contact.email', $intake->email)
        ->where('appointment.intake_contact.whatsapp', $intake->whatsapp)
        ->where('interviewConclusion.note', $outcome['note'])
        ->where('canConcludeInterview', false));
    $this->postJson($conclude, ['outcome' => 'close'])->assertUnprocessable()->assertJsonValidationErrors('outcome');
    $this->actingAs($assistant)->get($appointmentDetails)->assertInertia(fn (Assert $page) => $page
        ->where('interviewConclusion.outcome', 'continue')
        ->missing('interviewConclusion.note'));
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('interview.outcome', 'continue')->missing('interview.note'));
    $this->get(route('agenda.showInternalAppointment', ['appointment' => $active, 'from' => 'intake-details']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('backLabel', 'Detalle de solicitud')->where('backUrl', $details));
    $this->get(route('agenda.showInternalAppointment', ['appointment' => $active, 'from' => 'intake-list']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('backLabel', 'Solicitudes')->where('backUrl', route('intake.index')));

    $this->post(route('intake.createClient', ['intakeRequest' => $intake, 'from' => 'intake-list']))
        ->assertRedirect(route('intake.index'));
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page->where('requests.data', []));
    $client = User::query()->where('email', $intake->email)->sole();
    expect($client->role)->toBe(UserRole::Applicant)
        ->and($client->assigned_professional_id)->toBe($professional->id)
        ->and($active->fresh()?->client_id)->toBe($client->id);
    $this->post($profile)->assertRedirect($details);
    Notification::assertSentToTimes($client, AccountInvitation::class, 1);
    $client->markEmailAsVerified();
    $this->actingAs($client)->get(route('agenda.showAppointment', $active))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interviewConclusion', null)
            ->where('appointment.intake_contact', null)
            ->where('appointment.reason', 'Entrevista inicial'));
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

test('an interview marked as no-show can be scheduled again from the same request', function () {
    config(['appointments.initial_interview_price_usd' => '0']);
    $intake = interviewRequest();
    $professional = interviewProfessional();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $data = ['intake_request_id' => $intake->id, 'professional_id' => $professional->id];
    $details = route('intake.show', $intake);
    $store = route('agenda.storeInternalAppointment');
    $this->actingAs($assistant)->post($store, $data + ['starts_at' => '2026-12-04T09:00'])->assertRedirect($details);
    $original = Appointment::query()->sole();

    $this->travelTo(CarbonImmutable::parse('2026-12-04 15:00:00', 'UTC'));
    $this->actingAs($professional)->post(route('agenda.concludeInterview', $original), ['outcome' => 'no_show'])
        ->assertRedirect();
    $this->actingAs($assistant)->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('interview', null)->where('last_no_show', true));
    $this->postJson(route('intake.createClient', $intake))->assertUnprocessable()->assertJsonValidationErrors('profile');
    $this->post($store, $data + ['starts_at' => '2026-12-05T09:00'])->assertRedirect($details);
    $this->assertDatabaseCount('appointments', 2);
});

test('a referral requires a destination and assigns it when the client account is created', function () {
    config(['appointments.initial_interview_price_usd' => '0']);
    $intake = interviewRequest();
    $professional = interviewProfessional();
    $target = interviewProfessional();
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $this->actingAs($assistant)->post(route('agenda.storeInternalAppointment'), [
        'intake_request_id' => $intake->id,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
    ])->assertRedirect();

    $this->travelTo(CarbonImmutable::parse('2026-12-04 15:00:00', 'UTC'));
    $appointment = Appointment::query()->sole();
    $conclude = route('agenda.concludeInterview', $appointment);
    $history = route('agenda.updateClinicalSection', ['appointment' => $appointment, 'section' => 'history']);
    $notes = route('agenda.storeClinicalNote', $appointment);
    $createProfile = route('agenda.createPatientFromInterview', $appointment);
    $details = route('agenda.showInternalAppointment', $appointment);
    $this->actingAs($assistant)->get($details)->assertInertia(fn (Assert $page) => $page->where('clinical', null));
    $this->putJson($history, ['fields' => ['current_problem' => 'Historia ficticia']])->assertForbidden();
    $this->actingAs($professional)->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('canRecordAttendance', false)->where('clinical.intakeReason', $intake->reason)->where('clinical.sections.0.fields.reason', 'Motivo de consulta profesional'));
    $this->put($history, ['fields' => ['reason' => 'Motivo profesional ficticio', 'current_problem' => 'Historia ficticia']])->assertRedirect($details);
    $this->put(route('agenda.updateClinicalSection', ['appointment' => $appointment, 'section' => 'treatment']), [
        'fields' => ['treatment_plan' => 'Plan ficticio'],
    ])->assertRedirect($details);
    $this->postJson($createProfile)->assertUnprocessable()->assertJsonValidationErrors('profile');
    $this->postJson($notes, ['content' => 'Evolución ficticia'])->assertNotFound();
    $this->actingAs($professional)->postJson($conclude, ['outcome' => 'refer', 'referral_id' => $professional->id])
        ->assertUnprocessable()->assertJsonValidationErrors('referral_id');
    $this->post($conclude, ['outcome' => 'refer', 'referral_id' => $target->id])->assertRedirect();
    $this->actingAs($assistant)->get(route('intake.show', $intake))
        ->assertInertia(fn (Assert $page) => $page
            ->where('interview.outcome', 'refer')->where('referral_name', $target->name));
    $notice = $assistant->unreadNotifications()->where('type', IntakeReferred::TYPE)->sole();
    expect($notice->data)->toBe(['intake_request_id' => $intake->id]);
    $this->patch(route('notifications.open', $notice->id))->assertRedirect(route('intake.show', $intake));
    Notification::fake();
    $this->actingAs($target)->postJson($createProfile)->assertNotFound();
    $this->actingAs($professional)->get($details)->assertInertia(fn (Assert $page) => $page->where('canCreatePatient', true));
    $this->post($createProfile)->assertRedirect($details);
    $this->post($createProfile)->assertRedirect($details);
    $client = User::query()->where('email', $intake->email)->sole();
    expect($client->assigned_professional_id)->toBe($target->id)
        ->and($appointment->refresh()->professional_id)->toBe($professional->id);
    Notification::assertSentToTimes($client, AccountInvitation::class, 1);
    $this->actingAs($target)->get(route('clinicalRecords.show', $client))->assertInertia(fn (Assert $page) => $page
        ->where('intakeReason', $intake->reason)
        ->where('fields.current_problem', 'Historia ficticia')
        ->where('fields.treatment_plan', 'Plan ficticio')
        ->where('interviews.0.outcome', 'refer')->where('interviews.0.canOpenAppointment', false)
        ->has('notes', 0));
    $this->actingAs($professional)->get(route('clinicalRecords.show', $client))->assertNotFound();
    $this->putJson($history, ['fields' => ['current_problem' => 'Cambio ficticio']])->assertNotFound();
});

test('an assistant can discard a request without cancelling its existing interview', function () {
    config(['appointments.initial_interview_price_usd' => '0']);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = interviewProfessional();
    $intake = interviewRequest();
    $details = route('intake.show', $intake);
    $discard = route('intake.discard', $intake);
    $store = route('agenda.storeInternalAppointment');
    $initial = [
        'intake_request_id' => $intake->id,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
    ];
    $this->actingAs($professional)->patchJson($discard)->assertForbidden();
    $this->actingAs($assistant)->post($store, $initial)->assertRedirect($details);
    $appointment = Appointment::query()->sole();
    $reason = 'La persona indicó que no desea continuar.';
    $this->patchJson($discard)->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->patchJson($discard, ['reason' => str_repeat('a', 1001)])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->patch($discard, ['reason' => $reason])->assertRedirect($details);
    expect(DB::table('intake_requests')->where('id', $intake->id)->value('discard_reason'))->not->toContain($reason);
    $this->get($details)->assertInertia(fn (Assert $page) => $page
        ->where('intake.discarded', true)->where('intake.discard_reason', $reason));
    $this->get(route('intake.index'))->assertInertia(fn (Assert $page) => $page
        ->where('requests.data.0.discarded', true)->missing('requests.data.0.discard_reason'));
    $this->postJson($store, $initial)->assertUnprocessable()->assertJsonValidationErrors('intake_request_id');
    $this->postJson(route('intake.createClient', $intake))->assertUnprocessable()->assertJsonValidationErrors('profile');
    expect($appointment->refresh()->status)->toBe(Appointment::CONFIRMED);
});

test('staff can register a first contact and book the interview in one operation', function (UserRole $role, string $price, string $status) {
    Notification::fake();
    config(['appointments.initial_interview_price_usd' => $price]);
    $professional = interviewProfessional();
    $actor = $role === UserRole::Professional
        ? $professional
        : User::factory()->create(['role' => UserRole::Assistant]);
    $store = route('agenda.storeInternalAppointment');
    $details = [
        'first_contact' => true,
        'professional_id' => $professional->id,
        'starts_at' => '2026-12-04T09:00',
        'reason' => 'Motivo ficticio de la primera consulta.',
        'contact' => ['name' => 'Persona ficticia', 'email' => 'consulta@example.test', 'whatsapp' => '0990000000'],
    ];

    $this->actingAs($actor)->get(route('agenda.internalAppointments', ['request' => 1]))
        ->assertInertia(fn (Assert $page) => $page->where('initialInterviewPrice', $price));
    $this->postJson($store, $details)->assertUnprocessable()->assertJsonValidationErrors('contact.accepts_data_use');
    $details['contact']['accepts_data_use'] = true;
    if ($role === UserRole::Professional) {
        $this->postJson($store.'?validate_only=1', $details)->assertNoContent();
    }
    $this->assertDatabaseCount('intake_requests', 0);
    $this->assertDatabaseCount('appointments', 0);

    $response = $this->post($store, $details);
    $appointment = Appointment::query()->sole();
    $intake = IntakeRequest::query()->sole();
    $response->assertRedirect($role === UserRole::Professional
        ? route('agenda.showInternalAppointment', $appointment)
        : route('intake.show', $intake));
    expect($appointment->intake_request_id)->toBe($intake->id)
        ->and($appointment->professional_id)->toBe($professional->id)
        ->and($appointment->created_by)->toBe($actor->id)
        ->and($appointment->client_id)->toBeNull()
        ->and($appointment->status)->toBe($status)
        ->and($appointment->interview_price_usd)->toBe($price)
        ->and($intake->reason)->toBe($details['reason'])
        ->and($intake->whatsapp)->toBe('+593990000000');
    expect(User::query()->where('email', $intake->email)->exists())->toBeFalse();

    if ($status === Appointment::CONFIRMED) {
        Notification::assertSentOnDemand(GuestAppointmentConfirmed::class);
    } else {
        Notification::assertSentOnDemand(AppointmentScheduleMail::class);
        expect($appointment->paymentDeadline())->not->toBeNull();
    }
})->with([
    'professional books a free interview' => [UserRole::Professional, '0.00', Appointment::CONFIRMED],
    'assistant books a paid interview' => [UserRole::Assistant, '17.50', Appointment::HELD],
]);
