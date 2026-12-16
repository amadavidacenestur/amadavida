<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CarePackagePayment;
use App\Models\ClinicalRecord;
use App\Models\User;
use App\Services\PatientAccountBalance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 11)->setTime(14, 0));
    $this->professional = User::factory()->create([
        'role' => UserRole::Professional,
        'availability_schedule' => ['duration_minutes' => 60, 'days' => array_fill(0, 7, [['start' => '09:00', 'end' => '14:00']])],
    ]);
    $this->assistant = User::factory()->create(['role' => UserRole::Assistant]);
    $this->patient = User::factory()->create(['assigned_professional_id' => $this->professional->id]);
    $this->package = ClinicalRecord::query()->create(['patient_id' => $this->patient->id, 'fields' => []])
        ->carePackages()->create(['assigned_by' => $this->professional->id, 'session_count' => 1, 'price_cents' => 6050]);
});

test('a patient submits a partial transfer and assistance confirms it once', function () {
    Storage::fake('local');
    $route = route('carePackages.payments.store', $this->package);
    $details = fn (string $amount, string $voucher): array => [
        'amount' => $amount, 'bank' => 'Banco ficticio', 'paid_on' => '2026-12-11',
        'voucher' => $voucher, 'receipt' => UploadedFile::fake()->create('pago.pdf', 1, 'application/pdf'),
    ];

    $this->actingAs(User::factory()->create())->postJson($route, $details('20', 'A1'))->assertNotFound();
    $this->actingAs($this->patient)->post($route, $details('20', 'A1'))->assertRedirect();
    $this->postJson($route, $details('41', 'A2'))->assertUnprocessable()->assertJsonValidationErrors('amount');
    $payment = CarePackagePayment::query()->sole();
    $confirm = route('carePackages.payments.confirm', [$this->package, $payment]);
    $this->patchJson($confirm)->assertForbidden();

    $balance = PatientAccountBalance::forPatient($this->patient->id);
    expect($balance['total'])->toBe('0.00')
        ->and($balance['packages'][0]['available'])->toBe('40.50');

    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('clientDashboard.activeCarePackage.requiresMinimumAdvance', true));

    $this->actingAs($this->assistant)->patch($confirm)->assertRedirect();
    $this->patch($confirm)->assertRedirect();
    expect(PatientAccountBalance::forPatient($this->patient->id)['packages'][0]['credit'])->toBe('20.00');

    $this->package->payments()->create([
        'submitted_by' => $this->patient->id, 'amount_cents' => 4050,
    ])->forceFill(['confirmed_at' => now()])->save();
    $this->actingAs($this->patient)->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('clientDashboard.activeCarePackage.discountConfirmed', null)
        ->where('clientDashboard.activeCarePackage.requiresMinimumAdvance', false));
});

test('a covered appointment consumes capacity without an individual balance and cancellation frees capacity', function () {
    $this->actingAs($this->assistant);
    $booking = [
        'client_id' => $this->patient->id, 'professional_id' => $this->professional->id,
        'care_package_id' => $this->package->id, 'reason' => 'Sesión ficticia',
    ];
    $path = route('agenda.storeInternalAppointment');
    $this->post($path, $booking + ['starts_at' => '2026-12-11T10:00'])->assertRedirect();
    $appointment = Appointment::query()->sole();
    expect($appointment->session_price_usd)->toBeNull()
        ->and(PatientAccountBalance::forPatient($this->patient->id)['total'])->toBe('0.00');
    $this->postJson($path, $booking + ['starts_at' => '2026-12-11T11:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('care_package_id');
    $this->patch(route('agenda.changeAppointment', $appointment), [
        'action' => 'cancel', 'expected_start' => '2026-12-11T10:00', 'reason' => 'Cancelación ficticia',
    ])->assertRedirect();
    $this->post($path, $booking + ['starts_at' => '2026-12-11T11:00'])->assertRedirect();

    $newPackage = route('clinicalRecords.storeCarePackage', $this->patient);
    $data = ['sessions' => 4, 'price' => '60.50', 'validity_months' => 3];
    $this->actingAs($this->professional)->postJson($newPackage, $data)
        ->assertUnprocessable()->assertJsonValidationErrors('sessions');
    $this->travel(4)->hours();
    $this->postJson($newPackage, $data)->assertUnprocessable();
    $session = Appointment::query()->where('status', Appointment::CONFIRMED)->sole();
    $this->patch(route('agenda.recordAttendance', $session), ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertRedirect();
    expect(PatientAccountBalance::forPatient($this->patient->id)['total'])->toBe('20.00');
    $this->post($newPackage, $data)->assertRedirect(route('clinicalRecords.show', $this->patient));
});

test('paypal sandbox confirms a partial package payment and repeated returns never double count', function () {
    config(['services.paypal.checkout_enabled' => true, 'services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'demo', 'services.paypal.client_secret' => 'demo']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'demo']),
        '*/v2/checkout/orders' => Http::response(['id' => 'ORDER-1', 'links' => [
            ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1'],
        ]]),
        '*/v2/checkout/orders/ORDER-1/capture' => Http::response(['purchase_units' => [[
            'payments' => ['captures' => [[
                'id' => 'CAPTURE-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
            ]]],
        ]]]),
        '*/v2/checkout/orders/ORDER-1' => fn () => Http::response([
            'id' => 'ORDER-1', 'status' => 'APPROVED', 'purchase_units' => [[
                'custom_id' => CarePackagePayment::query()->sole()->paypal_reference,
                'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
            ]],
        ]),
    ]);

    $this->actingAs($this->patient)->post(route('carePackages.payments.paypal', $this->package), ['amount' => '20.00'])
        ->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER-1');
    $payment = CarePackagePayment::query()->sole();
    $url = route('carePackages.payments.paypalReturn', ['payment' => $payment, 'token' => 'ORDER-1']);
    $this->get($url)->assertRedirect(route('patientBilling.own'));
    $this->get($url)->assertRedirect(route('patientBilling.own'));
    expect(PatientAccountBalance::forPatient($this->patient->id)['packages'][0]['credit'])->toBe('20.00');
    Http::assertSentCount(5);
});

test('only performed sessions are charged and the first attendance determines the package rate', function (int $confirmedCents, bool $keepsDiscount, string $earned, string $balance, string $credit) {
    $this->package->forceFill(['session_count' => 4])->save();
    $this->package->payments()->create([
        'submitted_by' => $this->patient->id, 'amount_cents' => $confirmedCents,
    ])->forceFill(['confirmed_at' => now()])->save();
    $booking = [
        'client_id' => $this->patient->id, 'professional_id' => $this->professional->id,
        'care_package_id' => $this->package->id, 'reason' => 'Sesión ficticia',
    ];
    $this->actingAs($this->assistant)->post(route('agenda.storeInternalAppointment'), $booking + ['starts_at' => '2026-12-11T10:00'])->assertRedirect();
    $this->post(route('agenda.storeInternalAppointment'), $booking + ['starts_at' => '2026-12-11T11:00'])->assertRedirect();
    $sessions = Appointment::query()->orderBy('starts_at')->get();
    $first = route('agenda.recordAttendance', $sessions[0]);
    $second = route('agenda.recordAttendance', $sessions[1]);
    $this->actingAs($this->professional)->patchJson($first, ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertNotFound();
    $this->travel(4)->hours();
    $this->patch($first, ['attendance' => 'not_attended'])->assertRedirect();
    expect($this->package->refresh()->discount_confirmed)->toBeNull()
        ->and($this->package->coveredAppointments()->count())->toBe(1)
        ->and(PatientAccountBalance::forPatient($this->patient->id)['total'])->toBe('0.00');
    $this->actingAs($this->assistant)->patchJson($second, ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertForbidden();
    $this->actingAs($this->professional)->patchJson($second, ['attendance' => 'attended'])
        ->assertUnprocessable()->assertJsonValidationErrors('content');
    expect($sessions[1]->refresh()->attendance)->toBeNull();
    $this->patch($second, ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertRedirect();
    $this->postJson(route('clinicalRecords.storeNote', $this->patient), [
        'appointment_id' => $sessions[1]->id, 'content' => 'Segundo registro ficticio.',
    ])->assertUnprocessable()->assertJsonValidationErrors('appointment_id');
    $this->assertDatabaseCount('clinical_notes', 1);
    $this->patchJson($second, ['attendance' => 'attended', 'content' => 'Evolución ficticia de la sesión.'])->assertNotFound();
    $summary = PatientAccountBalance::forPatient($this->patient->id);
    expect($this->package->refresh()->discount_confirmed)->toBe($keepsDiscount)
        ->and($summary['packages'][0]['earned'])->toBe($earned)
        ->and($summary['total'])->toBe($balance)
        ->and($summary['packages'][0]['credit'])->toBe($credit);
})->with([
    'one cent below half charges the regular rate' => [3024, false, '20.00', '0.00', '10.24'],
    'exactly half keeps the discounted rate' => [3025, true, '15.13', '0.00', '15.12'],
]);

test('a patient can book with their own package and retains the public booking notice', function () {
    $other = User::factory()->create(['assigned_professional_id' => $this->professional->id]);
    $otherPackage = ClinicalRecord::query()->create(['patient_id' => $other->id, 'fields' => []])
        ->carePackages()->create(['assigned_by' => $this->professional->id, 'session_count' => 4, 'price_cents' => 6050]);
    $booking = route('agenda.storeAppointment');
    $payload = ['reason' => 'Sesión ficticia', 'care_package_id' => $this->package->id];

    $this->actingAs($this->patient)->get(route('agenda.appointments', ['request' => 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('carePackages', 1)->where('carePackages.0.id', $this->package->id));
    $this->postJson($booking, $payload + ['starts_at' => '2026-12-11T10:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('starts_at');
    $this->postJson($booking, ['reason' => 'Sesión ficticia', 'care_package_id' => $otherPackage->id, 'starts_at' => '2026-12-14T10:00'])
        ->assertUnprocessable()->assertJsonValidationErrors('care_package_id');

    $this->post($booking, $payload + ['starts_at' => '2026-12-14T10:00'])->assertRedirect();
    $appointment = Appointment::query()->sole();
    expect($appointment->care_package_id)->toBe($this->package->id)
        ->and($appointment->status)->toBe(Appointment::CONFIRMED)
        ->and($appointment->paymentDeadline())->toBeNull();
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('clientDashboard.activeCarePackage.available', 0)
        ->where('clientDashboard.activeCarePackage.minimumAdvance', '30.25'));

    $appointment->forceFill(['attendance' => Appointment::ATTENDED])->save();
    $this->get(route('dashboard'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('clientDashboard.activeCarePackage', null));
});

test('package expiry cancels future appointments once and disables unused capacity', function () {
    $this->package->forceFill(['expires_at' => now()->addDays(2)])->save();
    $booking = [
        'client_id' => $this->patient->id,
        'professional_id' => $this->professional->id,
        'care_package_id' => $this->package->id,
        'reason' => 'Actividad ficticia',
        'starts_at' => '2026-12-14T10:00',
    ];
    $this->actingAs($this->assistant)->post(route('agenda.storeInternalAppointment'), $booking)->assertRedirect();
    $this->artisan('care-packages:process-validity')->assertSuccessful();
    $this->artisan('care-packages:process-validity')->assertSuccessful();
    expect($this->patient->notifications()->where('type', 'care-package-payment-reminder')->count())->toBe(1);

    $this->travel(2)->days();
    $this->artisan('care-packages:process-validity')->assertSuccessful();
    $this->artisan('care-packages:process-validity')->assertSuccessful();
    expect(Appointment::query()->sole()->status)->toBe(Appointment::CANCELLED)
        ->and($this->package->refresh()->expired_sessions)->toBe(1)
        ->and(PatientAccountBalance::forPatient($this->patient->id)['packages'][0]['available'])->toBe('0.00');
    $this->assertDatabaseCount('appointment_changes', 1);
});

test('a package extension records its reason and moves the reminder dates', function () {
    $this->package->forceFill(['expires_at' => now()->addDays(2), 'expiry_reminders' => [15, 5]])->save();
    $url = route('clinicalRecords.extendCarePackage', [$this->patient, $this->package]);
    $form = ['months' => 1, 'reason' => 'Disponibilidad ficticia'];
    $this->actingAs($this->assistant)->patchJson($url, $form)->assertForbidden();
    $this->actingAs($this->professional)->patchJson($url, ['months' => 1])->assertUnprocessable()
        ->assertJsonValidationErrors('reason');
    $this->patch($url, $form)->assertRedirect();
    expect($this->package->refresh()->expires_at->toDateTimeString())->toBe('2027-01-13 14:00:00')
        ->and($this->package->expiry_reminders)->toBe([]);
    $this->assertDatabaseCount('care_package_extensions', 1);
});

test('a PayPal.Me reference can be verified manually and cannot be reused across appointments and packages', function () {
    config(['services.paypal.checkout_enabled' => false, 'services.paypal.client_id' => 'configured-client', 'services.paypal.client_secret' => 'configured-secret']);
    Http::fake();
    $appointment = Appointment::query()->create([
        'client_id' => $this->patient->id,
        'professional_id' => $this->professional->id,
        'created_by' => $this->patient->id,
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'status' => Appointment::HELD,
        'held_until' => now()->addHour(),
        'session_price_usd' => '20.00',
    ]);
    $details = ['bank' => 'PayPal', 'paid_on' => '2026-12-11', 'voucher' => 'TX123'];
    $packageRoute = route('carePackages.payments.store', $this->package);

    $this->actingAs($this->patient)
        ->postJson(route('carePackages.payments.paypal', $this->package), ['amount' => '20'])
        ->assertUnprocessable();
    Http::assertNothingSent();
    $this->post(route('agenda.storeTransfer', $appointment), $details)->assertRedirect();
    expect($appointment->transfer()->sole()->receipt_path)->toBeNull();

    $this->postJson($packageRoute, [...$details, 'amount' => '20', 'voucher' => 'tx123'])
        ->assertUnprocessable()->assertJsonValidationErrors('voucher');
    $this->post($packageRoute, [...$details, 'amount' => '20', 'voucher' => 'TX124'])->assertRedirect();
    $payment = $this->package->payments()->sole();
    expect($payment->receipt_path)->toBeNull()->and($payment->confirmed_at)->toBeNull();

    $this->actingAs($this->assistant)
        ->patch(route('carePackages.payments.confirm', [$this->package, $payment]))
        ->assertRedirect();
    expect($payment->refresh()->confirmed_at)->not->toBeNull();
});
