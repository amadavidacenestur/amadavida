<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentPayPalPayment;
use App\Models\CarePackagePayment;
use App\Services\CarePackagePayPal;
use App\Services\PayPalApi;
use App\Services\PayPalCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use JsonException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class PayPalAppointmentController extends Controller
{
    public function start(Request $request, Appointment $appointment, PayPalCheckout $checkout): Response
    {
        $this->authorizeClient($request, $appointment);

        try {
            return Inertia::location($checkout->start($appointment));
        } catch (ServiceUnavailableHttpException $error) {
            throw ValidationException::withMessages(['paypal' => $error->getMessage()]);
        }
    }

    public function returned(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->authorizeClient($request, $appointment);
        $orderId = $appointment->paypalPayment()->first()?->order_id;
        abort_unless($orderId !== null && $orderId === $request->query('token'), 404);

        return to_route('agenda.showAppointment', ['appointment' => $appointment, 'paypal_return' => 1]);
    }

    public function capture(Request $request, Appointment $appointment, PayPalCheckout $checkout): RedirectResponse
    {
        $this->authorizeClient($request, $appointment);

        try {
            $checkout->capture($appointment);
        } catch (ServiceUnavailableHttpException $error) {
            throw ValidationException::withMessages(['paypal' => $error->getMessage()]);
        }

        return to_route('agenda.showAppointment', $appointment);
    }

    public function webhook(Request $request, PayPalApi $api, PayPalCheckout $checkout, CarePackagePayPal $packages): Response
    {
        $webhookId = config('services.paypal.webhook_id');
        abort_unless(PayPalApi::configured() && is_string($webhookId) && $webhookId !== '', 503);

        $rawEvent = $request->getContent();
        try {
            $event = json_decode($rawEvent, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            abort(400);
        }
        abort_unless(is_array($event), 400);
        $fields = [
            'auth_algo' => 'PayPal-Auth-Algo',
            'cert_url' => 'PayPal-Cert-Url',
            'transmission_id' => 'PayPal-Transmission-Id',
            'transmission_sig' => 'PayPal-Transmission-Sig',
            'transmission_time' => 'PayPal-Transmission-Time',
        ];
        $signature = [];
        foreach ($fields as $key => $header) {
            $value = $request->header($header);
            abort_unless(is_string($value) && $value !== '', 400);
            $signature[$key] = $value;
        }

        abort_unless($api->verifyWebhook([...$signature, 'webhook_id' => $webhookId], $rawEvent), 403);
        $expectedStatuses = match ($event['event_type'] ?? null) {
            'PAYMENT.CAPTURE.COMPLETED' => ['COMPLETED'],
            'PAYMENT.CAPTURE.PENDING' => ['PENDING'],
            'PAYMENT.CAPTURE.DENIED' => ['DENIED', 'DECLINED'],
            default => [],
        };
        if ($expectedStatuses === []) {
            return response()->noContent();
        }

        $capture = $event['resource'] ?? null;
        $orderId = data_get($capture, 'supplementary_data.related_ids.order_id');
        abort_unless(is_array($capture) && is_string($orderId) && in_array($capture['status'] ?? null, $expectedStatuses, true), 422);

        $payment = AppointmentPayPalPayment::query()->where('order_id', $orderId)->first();
        if ($payment !== null) {
            $appointment = Appointment::query()->findOrFail($payment->appointment_id);
            try {
                $checkout->applyCapture($appointment, $payment, $capture);
            } catch (ValidationException) {
                abort(422, 'La captura no corresponde al pago registrado.');
            }
        }

        if ($payment === null) {
            $packagePayment = CarePackagePayment::query()->where('paypal_order', $orderId)->first();
            if ($packagePayment !== null) {
                try {
                    $packages->applyCapture($packagePayment, $capture);
                } catch (ValidationException) {
                    abort(422, 'La captura no corresponde al abono registrado.');
                }
            }
        }

        return response()->noContent();
    }

    private function authorizeClient(Request $request, Appointment $appointment): void
    {
        abort_unless($request->user()?->getAuthIdentifier() === $appointment->client_id, 404);
    }
}
