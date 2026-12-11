<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentPayPalPayment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class PayPalCheckout
{
    public function __construct(private readonly PayPalApi $api) {}

    public function start(Appointment $appointment): string
    {
        if (! PayPalApi::configured()) {
            $this->fail('PayPal no está disponible en este momento.');
        }

        $amount = PayPalApi::amount($appointment->session_price_usd ?? config('appointments.session_price_usd'));
        $payment = DB::transaction(function () use ($appointment, $amount): AppointmentPayPalPayment {
            $pending = $this->lockAppointment($appointment);
            $this->ensurePayable($pending);
            $existing = $pending->paypalPayment()->first();

            if ($existing !== null && $existing->status !== AppointmentPayPalPayment::CREATED) {
                $this->fail('Esta cita ya tiene un pago de PayPal registrado. Consulta su estado.');
            }

            if ($existing !== null) {
                return $existing;
            }

            if ($amount === null) {
                $this->fail('La tarifa de la sesión no está disponible.');
            }

            return $pending->paypalPayment()->create(['amount' => $amount]);
        }, 3);

        if (is_string($payment->approval_url)) {
            return $payment->approval_url;
        }

        $order = $this->api->createOrder(
            $payment->id,
            $payment->amount,
            route('agenda.paypalReturn', $appointment),
            route('agenda.showAppointment', $appointment),
        );
        $orderId = $order['id'] ?? null;
        $links = $order['links'] ?? null;
        $approval = collect(is_array($links) ? $links : [])->first(fn (mixed $link): bool => is_array($link)
            && in_array($link['rel'] ?? null, ['payer-action', 'approve'], true)
            && is_string($link['href'] ?? null)
            && parse_url($link['href'], PHP_URL_SCHEME) === 'https'
            && parse_url($link['href'], PHP_URL_HOST) === 'www.sandbox.paypal.com'
            && parse_url($link['href'], PHP_URL_USER) === null
            && parse_url($link['href'], PHP_URL_PORT) === null);

        if (! $this->validId($orderId) || ! is_array($approval)) {
            throw new ServiceUnavailableHttpException(null, 'No se pudo obtener el enlace de aprobación de PayPal.');
        }

        AppointmentPayPalPayment::query()->whereKey($payment->id)->whereNull('order_id')->update([
            'order_id' => $orderId,
            'approval_url' => $approval['href'],
        ]);

        return $payment->refresh()->approval_url ?? $approval['href'];
    }

    public function capture(Appointment $appointment): void
    {
        $payment = $appointment->paypalPayment()->first();
        $orderId = $payment?->order_id;
        if ($payment === null || $orderId === null) {
            $this->fail('Inicia el pago en PayPal antes de consultarlo.');
        }

        if ($payment->status === AppointmentPayPalPayment::COMPLETED || $payment->status === AppointmentPayPalPayment::DENIED) {
            return;
        }

        $order = $this->api->order($orderId);
        $unit = data_get($order, 'purchase_units.0');
        if (($order['id'] ?? null) !== $orderId
            || data_get($unit, 'custom_id') !== $payment->id
            || ! $this->matchesAmount(data_get($unit, 'amount'), $payment)) {
            $this->fail('La orden de PayPal no corresponde a esta cita.');
        }

        $capture = data_get($unit, 'payments.captures.0');
        if (is_array($capture)) {
            $this->applyCapture($appointment, $payment, $capture);

            return;
        }

        if (($order['status'] ?? null) !== 'APPROVED') {
            $this->fail('El pago aún debe aprobarse en PayPal.');
        }

        $shouldCapture = DB::transaction(function () use ($appointment, $payment): bool {
            $pending = $this->lockAppointment($appointment);
            $current = $pending->paypalPayment()->whereKey($payment->id)->firstOrFail();

            if (! in_array($current->status, [AppointmentPayPalPayment::CREATED, AppointmentPayPalPayment::PROCESSING], true)) {
                return false;
            }

            $this->ensurePayable($pending);
            $current->forceFill(['status' => AppointmentPayPalPayment::PROCESSING])->save();

            return true;
        }, 3);

        if (! $shouldCapture) {
            return;
        }

        $order = $this->api->capture($orderId, $payment->id);
        $capture = data_get($order, 'purchase_units.0.payments.captures.0');
        if (($order['id'] ?? null) !== $orderId || ! is_array($capture)) {
            throw new ServiceUnavailableHttpException(null, 'PayPal todavía no devolvió una captura. Consulta el estado del pago.');
        }

        $this->applyCapture($appointment, $payment, $capture);
    }

    /** @param array<string, mixed> $capture */
    public function applyCapture(Appointment $appointment, AppointmentPayPalPayment $payment, array $capture): void
    {
        $captureId = $capture['id'] ?? null;
        $status = match ($capture['status'] ?? null) {
            'COMPLETED' => AppointmentPayPalPayment::COMPLETED,
            'PENDING' => AppointmentPayPalPayment::PENDING,
            'DENIED', 'DECLINED' => AppointmentPayPalPayment::DENIED,
            default => null,
        };

        if (! $this->validId($captureId) || $status === null || ! $this->matchesAmount($capture['amount'] ?? null, $payment)) {
            $this->fail('La captura de PayPal no coincide con el pago de esta cita.');
        }

        DB::transaction(function () use ($appointment, $payment, $captureId, $status): void {
            $pending = $this->lockAppointment($appointment);
            $current = $pending->paypalPayment()->whereKey($payment->id)->firstOrFail();

            if ($current->capture_id !== null && $current->capture_id !== $captureId) {
                $this->fail('La captura de PayPal no coincide con el pago de esta cita.');
            }

            if ($current->status === AppointmentPayPalPayment::COMPLETED
                || ($current->status === AppointmentPayPalPayment::DENIED && $status === AppointmentPayPalPayment::PENDING)) {
                return;
            }

            $current->forceFill(['capture_id' => $captureId, 'status' => $status]);
            if ($status === AppointmentPayPalPayment::COMPLETED && $this->hasPayableSession($pending) && ! $pending->transfer()->exists()) {
                $pending->markPaymentConfirmed(null, $captureId);
                $pending->save();
                $current->applied_at = now();
            }
            $current->save();
        }, 3);
    }

    private function lockAppointment(Appointment $appointment): Appointment
    {
        User::query()->whereKey($appointment->professional_id)->lockForUpdate()->firstOrFail();

        return Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();
    }

    private function ensurePayable(Appointment $appointment): void
    {
        if (! $this->hasPayableSession($appointment) || $appointment->transfer()->exists()) {
            $this->fail('El apartado venció o la cita ya tiene otro pago registrado.');
        }
    }

    private function hasPayableSession(Appointment $appointment): bool
    {
        return ($appointment->status === Appointment::HELD && $appointment->hasActivePaymentWindow())
            || $appointment->hasOutstandingSessionBalance();
    }

    private function matchesAmount(mixed $amount, AppointmentPayPalPayment $payment): bool
    {
        return data_get($amount, 'currency_code') === 'USD'
            && PayPalApi::amount(data_get($amount, 'value')) === $payment->amount;
    }

    /** @phpstan-assert-if-true string $id */
    private function validId(mixed $id): bool
    {
        return is_string($id) && preg_match('/^[A-Z0-9-]{1,64}$/D', $id) === 1;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['paypal' => $message]);
    }
}
