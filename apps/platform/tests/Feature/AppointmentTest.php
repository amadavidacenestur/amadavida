<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentScheduleMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 14:00:00', 'UTC'));
});

test('customers can book at exactly 48 hours and receive a 12-hour hold', function () {
    $days = array_fill(0, 7, []);
    $days[2] = [['start' => '08:00', 'end' => '12:00']];
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60,
        'days' => $days,
    ]]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $this->actingAs($client);
    $this->postJson(route('agenda.storeAppointment'), [
        'professional_id' => $professional->id, 'starts_at' => '2026-12-02T09:00',
    ])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->assertDatabaseCount('appointments', 0);
    $this->postJson(route('agenda.storeAppointment'), [
        'professional_id' => $professional->id, 'starts_at' => '2026-12-02T08:00', 'reason' => 'Motivo ficticio de la sesión',
    ])->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $this->post(route('agenda.storeAppointment'), [
        'professional_id' => $professional->id, 'starts_at' => '2026-12-02T09:00', 'reason' => 'Motivo ficticio de la sesión',
    ])->assertRedirect();

    $appointment = Appointment::query()->sole();
    expect($appointment->client_id)->toBe($client->id)
        ->and($appointment->reason)->toBe('Motivo ficticio de la sesión')
        ->and(DB::table('appointments')->value('reason'))->not->toContain('Motivo ficticio de la sesión')
        ->and($appointment->starts_at)->toBe('2026-12-02 14:00:00')
        ->and($appointment->ends_at)->toBe('2026-12-02 15:00:00')
        ->and($appointment->held_until)->toBe('2026-12-01 02:00:00');

    $this->get(route('agenda.appointments'))->assertInertia(fn (Assert $page) => $page
        ->where('appointments.0.status', 'held')
        ->missing('appointments.0.reason')
        ->where('appointments.0.held_until', '2026-11-30T21:00'));
});

test('a competing booking fails during the hold and can succeed exactly at expiry', function () {
    $days = array_fill(0, 7, []);
    $days[3] = [['start' => '09:00', 'end' => '12:00']];
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60, 'days' => $days,
    ]]);
    $original = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $other = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $selection = ['professional_id' => $professional->id, 'starts_at' => '2026-12-03T09:00', 'reason' => 'Motivo ficticio de la sesión'];

    $this->actingAs($original)->post(route('agenda.storeAppointment'), $selection)->assertRedirect();
    $this->actingAs($other)->postJson(route('agenda.storeAppointment'), $selection)
        ->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $this->travel(12)->hours();
    $this->actingAs($original)->get(route('agenda.appointments'))->assertInertia(fn (Assert $page) => $page
        ->where('appointments.0.status', 'expired'));
    $this->actingAs($other)->post(route('agenda.storeAppointment'), $selection)->assertRedirect();

    expect(Appointment::query()->blocking()->sole()->client_id)->toBe($other->id);
});

test('an assistant and professional can register appointments outside the customer window and the calendar stays scoped', function () {
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']])]]);
    $otherProfessional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']])]]);
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    $selection = [
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'starts_at' => '2026-11-30T10:00', 'reason' => 'Motivo ficticio de la sesión',
        'ends_at' => '2026-11-30T11:00',
    ];
    $this->actingAs($assistant)->postJson(route('agenda.storeInternalAppointment'), array_replace($selection, [
        'starts_at' => '2026-11-30T08:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    $this->post(route('agenda.storeInternalAppointment'), $selection)->assertRedirect();
    $this->actingAs($professional)->postJson(route('agenda.storeInternalAppointment'), $selection)
        ->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $this->get(route('agenda.internalAppointments', ['request' => 1, 'date' => '2026-11-29']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('date', '2026-11-30')
            ->missing('availableDays.2026-11-29'));
    $this->postJson(route('agenda.storeInternalAppointment'), array_replace($selection, [
        'starts_at' => '2026-11-29T11:00',
    ]))->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $this->post(route('agenda.storeInternalAppointment'), array_replace($selection, [
        'client_id' => User::factory()->create()->id,
        'starts_at' => '2026-11-30T11:00', 'reason' => 'Motivo ficticio de la sesión', 'ends_at' => '2026-11-30T12:00',
        'professional_id' => $otherProfessional->id,
    ]))->assertRedirect();

    $month = route('agenda.calendarAppointments', ['month' => '2026-11']);
    $this->getJson($month)->assertOk()->assertJsonCount(2)->assertJsonPath('0.status', 'confirmed');
    $this->actingAs($otherProfessional)->getJson($month)->assertOk()->assertExactJson([]);
    $this->actingAs($client)->postJson(route('agenda.storeInternalAppointment'), $selection)->assertForbidden();
});

test('a closed exception prevents public booking and changing availability preserves an existing hold', function () {
    $days = array_fill(0, 7, []);
    $days[3] = [['start' => '09:00', 'end' => '12:00']];
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60, 'days' => $days,
    ]]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $selection = ['professional_id' => $professional->id, 'starts_at' => '2026-12-03T09:00', 'reason' => 'Motivo ficticio de la sesión'];
    $this->actingAs($client)->post(route('agenda.storeAppointment'), $selection)->assertRedirect();

    $this->actingAs($professional)->put(route('agenda.updateAvailability'), [
        'duration_minutes' => 90, 'days' => $days,
        'settings' => ['exceptions' => [['date' => '2026-12-03', 'ranges' => []]]],
    ])->assertRedirect();

    $this->actingAs($client)->get(route('agenda.appointments', [
        'professional_id' => $professional->id, 'date' => '2026-12-03',
    ]))->assertInertia(fn (Assert $page) => $page->where('slots', [])->where('appointments.0.ends_at', '2026-12-03T10:00'));
});

test('public booking honors the pause and daily limit while internal appointments can fill the agenda', function () {
    $days = array_fill(0, 7, []);
    $days[3] = [['start' => '09:00', 'end' => '13:00']];
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60, 'days' => $days,
        'settings' => ['buffer_minutes' => 15, 'daily_limit' => 1],
    ]]);
    $client = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $filters = ['professional_id' => $professional->id, 'date' => '2026-12-03'];

    $this->actingAs($client)->get(route('agenda.appointments', $filters))->assertInertia(fn (Assert $page) => $page
        ->has('slots', 3)
        ->where('availableDays.2026-12-03', 3)
        ->where('slots.1.start', '2026-12-03T10:15'));

    $this->post(route('agenda.storeAppointment'), [
        'professional_id' => $professional->id, 'starts_at' => '2026-12-03T09:00', 'reason' => 'Motivo ficticio de la sesión',
    ])->assertRedirect();
    $this->get(route('agenda.appointments', $filters))->assertInertia(fn (Assert $page) => $page->where('slots', [])->missing('availableDays.2026-12-03'));

    $this->actingAs($professional)->post(route('agenda.storeInternalAppointment'), [
        'client_id' => $client->id, 'starts_at' => '2026-12-03T10:15', 'reason' => 'Motivo ficticio de la sesión',
    ])->assertRedirect();
    expect(Appointment::query()->count())->toBe(2);
});

test('customer calendars show multiple eligible dates and ignore a former advance limit', function () {
    $professional = User::factory()->create([
        'role' => UserRole::Professional,
        'availability_schedule' => [
            'duration_minutes' => 60,
            'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '11:00']]),
            'settings' => ['maximum_days' => 3],
        ],
    ]);
    $this->actingAs(User::factory()->create(['assigned_professional_id' => $professional->id]));

    $this->get(route('agenda.appointments', ['professional_id' => $professional->id, 'date' => '2026-12-02']))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('availableDays.2026-12-01')
            ->where('availableDays.2026-12-02', 2)
            ->where('availableDays.2026-12-03', 2)
            ->where('availableDays.2026-12-31', 2));

    $this->get(route('agenda.appointments', ['professional_id' => $professional->id, 'date' => '2027-01-10']))
        ->assertInertia(fn (Assert $page) => $page->where('availableDays.2027-01-10', 2));

    $this->post(route('agenda.storeAppointment'), [
        'professional_id' => $professional->id, 'starts_at' => '2027-01-10T09:00', 'reason' => 'Motivo ficticio de la sesión',
    ])->assertRedirect()->assertInertiaFlash('toast', [
        'type' => 'success',
        'message' => 'Sesión apartada. Queda pendiente de pago.',
    ]);

    expect(Appointment::query()->sole()->status)->toBe(Appointment::HELD);
});

test('an assistant can open the internal booking form with either account preselected', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']])]]);
    $client = User::factory()->create();

    $this->actingAs($assistant)->get(route('agenda.internalAppointments', [
        'request' => 1, 'client_id' => $client->id,
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('requesting', true)->where('clientId', $client->id)->where('professionalId', null));

    $this->get(route('agenda.internalAppointments', [
        'request' => 1, 'professional_id' => $professional->id,
    ]))->assertInertia(fn (Assert $page) => $page
        ->where('requesting', true)->where('professionalId', $professional->id)->where('clientId', null));

    $this->post(route('agenda.storeInternalAppointment'), [
        'professional_id' => $professional->id,
        'client_id' => $client->id,
        'starts_at' => '2026-12-01T09:00',
        'ends_at' => '2026-12-01T10:00',
        'reason' => 'Motivo ficticio',
    ])->assertRedirect()->assertInertiaFlash('toast.message', 'Cita agendada. El cargo se registra cuando se confirme que la sesión se realizó.');

    $this->actingAs($client)->get(route('agenda.appointments'))->assertInertia(fn (Assert $page) => $page
        ->where('appointments.0.status', Appointment::CONFIRMED)
        ->where('appointments.0.has_outstanding_balance', false)
        ->where('appointments.0.held_until', null));
});

test('the internal calendar suggests same-day hours that public booking cannot offer', function () {
    $professional = User::factory()->create([
        'role' => UserRole::Professional,
        'availability_schedule' => [
            'duration_minutes' => 60,
            'days' => array_fill(0, 7, [['start' => '10:00', 'end' => '12:00']]),
        ],
    ]);
    $filters = ['professional_id' => $professional->id, 'date' => '2026-11-30'];

    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]))
        ->get(route('agenda.internalAppointments', $filters + ['request' => 1]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('availableDays.2026-11-30', 2)
            ->where('slots.0.start', '2026-11-30T10:00'));

    $this->get(route('agenda.internalAppointments', $filters))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listFilters.date', '2026-11-30')
            ->where('listFilters.professionalId', $professional->id));
    $this->get(route('agenda.internalAppointments'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('listFilters.date', null)
            ->where('listFilters.professionalId', null));

    $this->actingAs(User::factory()->create())
        ->get(route('agenda.appointments', $filters))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('availableDays.2026-11-30')
            ->where('slots', []));
});

test('an assistant can book and move a session today and verify payment after it takes place', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '08:00', 'end' => '12:00']]),
    ]]);
    $client = User::factory()->create();
    $booking = ['professional_id' => $professional->id, 'client_id' => $client->id, 'reason' => 'Sesión ficticia'];
    $url = route('agenda.storeInternalAppointment');
    $this->actingAs($assistant)->postJson($url, $booking + ['starts_at' => '2026-11-30T08:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    $this->post($url, $booking + ['starts_at' => '2026-11-30T10:00'])->assertRedirect();
    $appointment = Appointment::query()->sole();
    $this->getJson(route('agenda.changeSlots', ['appointment' => $appointment, 'date' => '2026-11-30']))
        ->assertOk()->assertJsonFragment(['2026-11-30T11:00']);
    $this->patch(route('agenda.changeAppointment', $appointment), [
        'action' => 'reschedule', 'expected_start' => '2026-11-30T10:00', 'starts_at' => '2026-11-30T11:00', 'reason' => 'Cambio ficticio',
    ])->assertRedirect();

    $this->get(route('staff.showClient', $client))->assertInertia(fn (Assert $page) => $page
        ->where('nextAppointment.id', $appointment->id)
        ->where('nextAppointment.startsAt', '2026-11-30T11:00')
        ->where('nextAppointment.professional', $professional->name));

    $this->travel(2)->days();
    expect($appointment->refresh()->hasOutstandingSessionBalance())->toBeFalse();
    $attendance = route('agenda.recordAttendance', $appointment);
    $this->actingAs($professional)->patch($attendance, ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertRedirect();
    $this->actingAs($assistant);
    expect($appointment->refresh()->status)->toBe(Appointment::CONFIRMED)
        ->and($appointment->hasOutstandingSessionBalance())->toBeTrue();
    $this->get(route('staff.showClient', $client))->assertInertia(fn (Assert $page) => $page
        ->where('nextAppointment', null));
    $this->get(route('patientBilling.forPatient', $client))->assertInertia(fn (Assert $page) => $page
        ->where('balance.total', '20.00')->where('balance.sessions.0.id', $appointment->id));
    $this->actingAs($client)->get(route('patientBilling.forPatient', $client))->assertForbidden();
    $this->get(route('patientBilling.own'))->assertInertia(fn (Assert $page) => $page
        ->where('balance.total', '20.00'));

    $this->actingAs($assistant)->post(route('agenda.storeTransfer', $appointment), [
        'bank' => 'Banco de pruebas', 'paid_on' => '2026-12-02', 'voucher' => 'PRUEBA-01',
        'receipt' => UploadedFile::fake()->create('comprobante.pdf', 8, 'application/pdf'),
    ])->assertRedirect();
    $this->patch(route('agenda.verifyPayment', $appointment))->assertRedirect();
    expect($appointment->refresh()->hasOutstandingSessionBalance())->toBeFalse();
    $this->get(route('patientBilling.forPatient', $client))->assertInertia(fn (Assert $page) => $page
        ->where('balance.total', '0.00')->where('balance.sessions', []));
});

test('the assistant sees appointments across professionals and can verify an externally checked payment', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    $professionals = User::factory()->count(2)->create([
        'role' => UserRole::Professional,
        'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']])],
    ]);
    $this->actingAs($assistant);
    foreach ($professionals as $index => $professional) {
        $this->post(route('agenda.storeInternalAppointment'), [
            'professional_id' => $professional->id, 'client_id' => $index === 0 ? $client->id : User::factory()->create()->id,
            'starts_at' => '2026-12-0'.($index + 1).'T09:00', 'reason' => 'Motivo ficticio',
        ])->assertRedirect();
    }
    $this->get(route('agenda.internalAppointments'))->assertInertia(fn (Assert $page) => $page
        ->has('appointments', 2)->where('appointments.0.professional_name', $professionals[1]->name));
    $this->get(route('agenda.internalAppointments', ['professional_id' => $professionals[0]->id]))
        ->assertInertia(fn (Assert $page) => $page->has('appointments', 1));

    $appointment = Appointment::query()->firstOrFail();
    $detail = route('agenda.showInternalAppointment', ['appointment' => $appointment, 'from' => 'payments']);
    $this->get($detail)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('AppointmentDetails')
        ->where('appointment.reason', 'Motivo ficticio')
        ->where('backUrl', route('agenda.payments')));
    $this->actingAs($professionals[0])->get($detail)->assertOk();
    $this->actingAs($professionals[1])->get($detail)->assertNotFound();
    $this->actingAs(User::factory()->create())
        ->get(route('agenda.showAppointment', $appointment))->assertNotFound();
    $this->actingAs($client)->get(route('agenda.showAppointment', $appointment))->assertOk();

    $url = route('agenda.verifyPayment', $appointment);
    $this->actingAs($client)->patchJson($url, ['voucher' => 'TEST-001'])->assertForbidden();
    $this->actingAs($assistant)->patchJson($url, ['voucher' => 'TEST-001'])
        ->assertUnprocessable()->assertJsonValidationErrors('voucher');
    $appointment->transfer()->create([
        'submitted_by' => $assistant->id, 'bank' => 'Banco de pruebas',
        'paid_on' => '2026-11-30', 'voucher' => 'TEST-001', 'receipt_path' => 'appointment-transfers/test.png',
    ]);
    $this->patch($url)->assertRedirect();
    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id, 'status' => Appointment::CONFIRMED,
        'payment_reference' => 'TEST-001', 'payment_verified_by' => $assistant->id,
    ]);
    $this->patchJson($url, ['voucher' => 'TEST-002'])->assertUnprocessable()->assertJsonValidationErrors('voucher');
    $expired = Appointment::query()->whereKeyNot($appointment->id)->sole();
    $expired->update(['status' => Appointment::HELD, 'held_until' => now()]);
    $this->patchJson(route('agenda.verifyPayment', $expired), ['voucher' => 'TEST-003'])
        ->assertUnprocessable()->assertJsonValidationErrors('voucher');
});

test('only assistants can save a new appointment with an already verified voucher', function () {
    Storage::fake('local');
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    $professional = User::factory()->create([
        'role' => UserRole::Professional,
        'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']])],
    ]);
    $url = route('agenda.storeInternalAppointment');
    $details = [
        'client_id' => $client->id, 'professional_id' => $professional->id,
        'starts_at' => '2026-12-03T09:00', 'reason' => 'Motivo ficticio', 'confirm_payment' => true,
        'bank' => 'Banco ficticio', 'paid_on' => '2026-11-30',
    ];

    $this->actingAs($professional)->postJson($url, [...$details, 'voucher' => '0008'])->assertForbidden();
    $this->actingAs($client)->postJson(route('agenda.storeAppointment'), [...$details, 'voucher' => '0008'])->assertForbidden();
    $this->actingAs($assistant)->postJson($url, $details)->assertUnprocessable()->assertJsonValidationErrors('voucher');
    $this->assertDatabaseCount('appointments', 0);

    $this->post($url, [...$details, 'voucher' => '0008'])->assertRedirect(route('agenda.internalAppointments'));
    $this->assertDatabaseHas('appointments', [
        'client_id' => $client->id,
        'status' => Appointment::CONFIRMED,
        'payment_reference' => '0008',
        'payment_verified_by' => $assistant->id,
        'held_until' => null,
    ]);
    $appointment = Appointment::query()->sole();
    expect($appointment->payment_verified_at)->not->toBeNull()
        ->and($appointment->transfer()->sole()->receipt_path)->toBeNull();
    $this->get(route('agenda.previewReceipt', $appointment))->assertNotFound();

    $this->post($url, [
        ...$details,
        'starts_at' => '2026-12-03T10:00',
        'voucher' => '0009',
        'receipt' => UploadedFile::fake()->createWithContent('comprobante.pdf', '%PDF-1.4'),
    ])->assertRedirect(route('agenda.internalAppointments'));
    $withReceipt = Appointment::query()->where('payment_reference', '0009')->sole();
    Storage::disk('local')->assertExists($withReceipt->transfer()->sole()->receipt_path);
    $this->get(route('agenda.previewReceipt', $withReceipt))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename=comprobante.pdf');
});

test('the first regular appointment assigns the professional and only that professional can refer the client', function () {
    $assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $client = User::factory()->create();
    [$first, $next] = User::factory()->count(2)->create([
        'role' => UserRole::Professional,
        'availability_schedule' => [
            'duration_minutes' => 60,
            'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']]),
        ],
    ])->all();
    $slot = ['starts_at' => '2026-12-03T09:00', 'reason' => 'Motivo ficticio'];
    $this->actingAs($client)->postJson(route('agenda.storeAppointment'), $slot + ['professional_id' => $next->id])
        ->assertUnprocessable()->assertJsonValidationErrors('professional_id');

    $data = $slot + ['professional_id' => $first->id, 'client_id' => $client->id];
    $this->actingAs($assistant)->post(route('agenda.storeInternalAppointment'), $data)->assertRedirect();
    $appointment = Appointment::query()->sole();
    expect($client->fresh()->assigned_professional_id)->toBe($first->id);
    $this->postJson(route('agenda.storeInternalAppointment'), array_replace($data, ['professional_id' => $next->id]))
        ->assertUnprocessable()->assertJsonValidationErrors('professional_id');

    $referral = route('agenda.referClient', $appointment);
    $target = ['target_professional_id' => $next->id, 'description' => 'Motivo ficticio de derivación'];
    $this->patchJson($referral, $target)->assertForbidden();
    $this->actingAs($next)->patchJson($referral, $target)->assertNotFound();
    $this->actingAs($first)->patchJson(route('agenda.referClient', ['appointment' => $appointment, 'validate_only' => 1]), $target)
        ->assertNoContent();
    expect($client->refresh()->assigned_professional_id)->toBe($first->id);
    expect($assistant->notifications()->where('type', AppointmentActivity::CLIENT_REFERRED)->exists())->toBeFalse();
    $this->patchJson($referral, ['target_professional_id' => $next->id])
        ->assertUnprocessable()->assertJsonValidationErrors('description');
    $this->patch(route('clinicalRecords.refer', $client), $target)->assertRedirect(route('clinicalRecords.index'));
    $stored = DB::table('patient_referrals')->sole();
    expect($stored->description)->not->toContain($target['description']);
    foreach ([$assistant, $next] as $recipient) {
        $notice = $recipient->unreadNotifications()->where('type', AppointmentActivity::CLIENT_REFERRED)->sole();
        expect($notice->data)->toBe(['record_id' => $client->id]);
    }
    $this->actingAs($next)->postJson(route('agenda.storeInternalAppointment', ['validate_only' => 1]), [
        'client_id' => $client->id, 'starts_at' => '2026-12-03T10:00', 'reason' => 'Motivo ficticio',
    ])->assertNoContent();
    $this->assertDatabaseCount('appointments', 1);
    expect($client->fresh()->assigned_professional_id)->toBe($next->id)
        ->and($appointment->fresh()->professional_id)->toBe($first->id);
    $this->actingAs($first)->patchJson($referral, $target)->assertNotFound();

    $this->actingAs($client->refresh())->get(route('agenda.appointments', ['professional_id' => $first->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('professionalId', $next->id)
            ->where('assignedProfessional', $next->name)
            ->where('professionals', []));
    $this->post(route('agenda.storeAppointment'), [
        'professional_id' => $first->id, 'starts_at' => '2026-12-03T10:00', 'reason' => 'Motivo ficticio',
    ])->assertRedirect();
    expect(Appointment::query()->latest('id')->firstOrFail()->professional_id)->toBe($next->id);
});

test('an individual appointment booked by the professional is payable and only becomes a debt after attendance', function () {
    Notification::fake();
    $professional = User::factory()->create(['role' => UserRole::Professional, 'availability_schedule' => [
        'duration_minutes' => 60,
        'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '12:00']]),
    ]]);
    $patient = User::factory()->create(['assigned_professional_id' => $professional->id]);
    $booking = ['client_id' => $patient->id, 'reason' => 'Consulta ficticia'];
    $store = route('agenda.storeInternalAppointment');

    $this->actingAs($professional)->post($store, $booking + ['starts_at' => '2026-12-02T10:00'])->assertRedirect();
    $appointment = Appointment::query()->sole();
    expect($appointment->status)->toBe(Appointment::PAYMENT_PENDING)
        ->and($appointment->hasOutstandingSessionBalance())->toBeFalse()
        ->and($appointment->paymentDeadline())->toBeNull();
    Notification::assertSentTo($patient, AppointmentScheduleMail::class,
        fn ($notice) => in_array('Valor a pagar: USD 20.00.', $notice->toMail($patient)->introLines, true));

    $this->actingAs($patient)->get(route('patientBilling.own'))->assertInertia(fn (Assert $page) => $page
        ->where('balance.total', '0.00'));

    $this->travel(1)->day();
    $this->actingAs($professional)->postJson($store, $booking + ['starts_at' => '2026-12-02T10:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('starts_at');

    $this->travel(2)->days();
    $this->patch(route('agenda.recordAttendance', $appointment), [
        'attendance' => Appointment::ATTENDED, 'content' => 'Evolución ficticia.',
    ])->assertRedirect();

    $this->actingAs($patient)->get(route('patientBilling.own'))->assertInertia(fn (Assert $page) => $page
        ->where('balance.total', '20.00')->where('balance.sessions.0.id', $appointment->id));
    $this->post(route('agenda.storeTransfer', $appointment), [
        'bank' => 'Banco ficticio', 'paid_on' => '2026-12-03', 'voucher' => 'PRUEBA-01',
        'receipt' => UploadedFile::fake()->create('comprobante.pdf', 8, 'application/pdf'),
    ])->assertRedirect();
    $this->actingAs(User::factory()->create(['role' => UserRole::Assistant]))
        ->patch(route('agenda.verifyPayment', $appointment))->assertRedirect();
    expect($appointment->refresh()->hasOutstandingSessionBalance())->toBeFalse();
});
