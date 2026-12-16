<?php

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentPayPalPayment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 14:00:00', 'UTC'));
    config([
        'appointments.session_price_usd' => '20.00',
        'services.paypal.checkout_enabled' => true, 'services.paypal.mode' => 'sandbox',
        'services.paypal.client_id' => 'sandbox-test-client',
        'services.paypal.client_secret' => 'sandbox-test-secret',
        'services.paypal.webhook_id' => 'sandbox-test-webhook',
    ]);

    Http::preventStrayRequests();
});

function paypalAppointment(User $client): Appointment
{
    $professional = User::factory()->create(['role' => UserRole::Professional]);

    return Appointment::query()->create([
        'client_id' => $client->id,
        'professional_id' => $professional->id,
        'created_by' => $client->id,
        'starts_at' => '2026-12-04 15:00:00',
        'ends_at' => '2026-12-04 16:00:00',
        'status' => Appointment::HELD,
        'held_until' => '2026-12-02 02:00:00',
    ]);
}

function openedPayPalOrder(Appointment $appointment): AppointmentPayPalPayment
{
    $payment = $appointment->paypalPayment()->create(['amount' => '20.00']);
    $payment->forceFill(['order_id' => 'ORDER-123', 'approval_url' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123'])->save();

    return $payment;
}

function paypalCaptureData(string $status, string $amount = '20.00', string $currency = 'USD'): array
{
    return [
        'id' => 'CAPTURE-456',
        'status' => $status,
        'amount' => ['value' => $amount, 'currency_code' => $currency],
        'supplementary_data' => ['related_ids' => ['order_id' => 'ORDER-123']],
    ];
}

function paypalWebhookHeaders(): array
{
    return [
        'PayPal-Auth-Algo' => 'SHA256withRSA',
        'PayPal-Cert-Url' => 'https://api.sandbox.paypal.com/fixture-cert',
        'PayPal-Transmission-Id' => 'transmission-test',
        'PayPal-Transmission-Sig' => 'signature-test',
        'PayPal-Transmission-Time' => '2026-12-01T14:00:00Z',
    ];
}

test('a customer creates and reuses a PayPal order using the stored server price', function () {
    $customer = User::factory()->create();
    $appointment = paypalAppointment($customer);
    $approval = 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER-123';

    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-token']),
        '*/v2/checkout/orders' => Http::response([
            'id' => 'ORDER-123',
            'links' => [['rel' => 'payer-action', 'href' => $approval]],
        ], 201),
    ]);

    $url = route('agenda.paypalStart', $appointment);
    $this->actingAs(User::factory()->create())->post($url)->assertNotFound();
    $this->actingAs($customer)->post($url, ['amount' => '0.01'], ['X-Inertia' => 'true'])
        ->assertStatus(409)->assertHeader('X-Inertia-Location', $approval);

    $payment = $appointment->paypalPayment()->sole();
    expect($payment->amount)->toBe('20.00');
    Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/v2/checkout/orders')
        && $request['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => '20.00']
        && $request['purchase_units'][0]['custom_id'] === $payment->id
        && $request->hasHeader('PayPal-Request-Id', $payment->id));

    config(['appointments.session_price_usd' => '25.00']);
    $this->post($url)->assertRedirect($approval);
    Http::assertSentCount(2);
    expect($appointment->fresh()?->status)->toBe(Appointment::HELD);
});

test('a matching captured PayPal order confirms the appointment once', function () {
    $client = User::factory()->create();
    $appointment = paypalAppointment($client);
    $payment = openedPayPalOrder($appointment);
    $capture = paypalCaptureData('COMPLETED');

    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-token']),
        '*/v2/checkout/orders/ORDER-123' => Http::response([
            'id' => 'ORDER-123', 'status' => 'APPROVED',
            'purchase_units' => [[
                'custom_id' => $payment->id,
                'amount' => ['currency_code' => 'USD', 'value' => '20.00'],
            ]],
        ]),
        '*/v2/checkout/orders/ORDER-123/capture' => Http::response([
            'id' => 'ORDER-123',
            'purchase_units' => [['payments' => ['captures' => [$capture]]]],
        ]),
    ]);

    $return = route('agenda.paypalReturn', ['appointment' => $appointment, 'token' => 'ORDER-123']);
    $url = route('agenda.paypalCapture', $appointment);
    $this->actingAs($client)->get($return)->assertRedirect(route('agenda.showAppointment', [
        'appointment' => $appointment, 'paypal_return' => 1,
    ]));
    Http::assertNothingSent();
    $this->post($url)->assertRedirect(route('agenda.showAppointment', $appointment));
    $this->post($url)->assertRedirect();

    $this->assertDatabaseHas('appointments', [
        'id' => $appointment->id, 'status' => Appointment::CONFIRMED,
        'payment_reference' => 'CAPTURE-456', 'payment_verified_by' => null,
    ]);
    expect($payment->fresh()?->applied_at)->not->toBeNull();
    Http::assertSentCount(3);
});

test('PayPal does not capture an order with a mismatched price', function () {
    $client = User::factory()->create();
    $appointment = paypalAppointment($client);
    $payment = openedPayPalOrder($appointment);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-token']),
        '*/v2/checkout/orders/ORDER-123' => Http::response([
            'id' => 'ORDER-123', 'status' => 'APPROVED',
            'purchase_units' => [[
                'custom_id' => $payment->id,
                'amount' => ['currency_code' => 'USD', 'value' => '0.01'],
            ]],
        ]),
    ]);

    $this->actingAs($client)->postJson(route('agenda.paypalCapture', $appointment))
        ->assertUnprocessable()->assertJsonValidationErrors('paypal');
    Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/capture'));
    expect($appointment->fresh()?->status)->toBe(Appointment::HELD);
});

test('signed pending and completed webhooks are idempotent and a bad signature cannot confirm', function () {
    $appointment = paypalAppointment(User::factory()->create());
    $payment = openedPayPalOrder($appointment);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-token']),
        '*/v1/notifications/verify-webhook-signature' => Http::sequence()
            ->push(['verification_status' => 'FAILURE'])
            ->push(['verification_status' => 'SUCCESS'])
            ->push(['verification_status' => 'SUCCESS'])
            ->push(['verification_status' => 'SUCCESS']),
    ]);

    $url = route('agenda.paypalWebhook');
    $headers = paypalWebhookHeaders();
    $completed = ['event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => paypalCaptureData('COMPLETED')];
    $this->postJson($url, $completed, $headers)->assertForbidden();
    expect($appointment->fresh()?->status)->toBe(Appointment::HELD);

    $this->postJson($url, ['event_type' => 'PAYMENT.CAPTURE.PENDING', 'resource' => paypalCaptureData('PENDING')], $headers)
        ->assertNoContent();
    expect($appointment->fresh()?->status)->toBe(Appointment::HELD)
        ->and($payment->fresh()?->status)->toBe(AppointmentPayPalPayment::PENDING);

    $this->postJson($url, $completed, $headers)->assertNoContent();
    $appliedAt = $payment->fresh()?->applied_at;
    $this->travel(1)->minute();
    $this->postJson($url, $completed, $headers)->assertNoContent();
    expect($appointment->fresh()?->status)->toBe(Appointment::CONFIRMED)
        ->and($payment->fresh()?->applied_at?->toISOString())->toBe($appliedAt?->toISOString());
});

test('denied payments and captures received after expiration never confirm the appointment', function () {
    $appointment = paypalAppointment(User::factory()->create());
    $payment = openedPayPalOrder($appointment);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'sandbox-token']),
        '*/v1/notifications/verify-webhook-signature' => Http::response(['verification_status' => 'SUCCESS']),
    ]);
    $url = route('agenda.paypalWebhook');
    $headers = paypalWebhookHeaders();

    $this->postJson($url, [
        'event_type' => 'PAYMENT.CAPTURE.DENIED', 'resource' => paypalCaptureData('DECLINED'),
    ], $headers)->assertNoContent();
    expect($payment->fresh()?->status)->toBe(AppointmentPayPalPayment::DENIED)
        ->and($appointment->fresh()?->status)->toBe(Appointment::HELD);

    $this->travelTo(CarbonImmutable::parse('2026-12-02 02:00:00', 'UTC'));
    $this->postJson($url, [
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => paypalCaptureData('COMPLETED', '20.00', 'EUR'),
    ], $headers)->assertUnprocessable();
    $this->postJson($url, [
        'event_type' => 'PAYMENT.CAPTURE.COMPLETED', 'resource' => paypalCaptureData('COMPLETED'),
    ], $headers)->assertNoContent();
    expect($payment->fresh()?->status)->toBe(AppointmentPayPalPayment::COMPLETED)
        ->and($payment->fresh()?->applied_at)->toBeNull()
        ->and($appointment->fresh()?->status)->toBe(Appointment::HELD);
});
