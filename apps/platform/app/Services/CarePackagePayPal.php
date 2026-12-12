<?php

namespace App\Services;

use App\Models\CarePackage;
use App\Models\CarePackagePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CarePackagePayPal
{
    public function __construct(private readonly PayPalApi $api) {}

    public function start(CarePackage $package, int $patientId, string $amount): string
    {
        $cents = (int) str_replace('.', '', $amount);
        $payment = DB::transaction(function () use ($package, $patientId, $cents): CarePackagePayment {
            $locked = CarePackage::query()->lockForUpdate()->findOrFail($package->id);
            $payments = $locked->payments()->whereNull('cancelled_at');
            $existing = (clone $payments)->where('method', 'paypal')->whereNull('confirmed_at')->first();
            if ($existing !== null) {
                abort_unless($existing->submitted_by === $patientId, 404);

                if ($existing->amount_cents !== $cents) {
                    throw ValidationException::withMessages(['amount' => 'Retoma o cancela el abono de PayPal en curso antes de iniciar otro.']);
                }

                return $existing;
            }

            if ($cents < 1 || $cents > $locked->payableLimitCents() - $payments->sum('amount_cents')) {
                throw ValidationException::withMessages(['amount' => 'El abono debe ser mayor a cero y no superar el saldo disponible.']);
            }

            $payment = $locked->payments()->make(['submitted_by' => $patientId, 'amount_cents' => $cents]);
            $payment->forceFill(['method' => 'paypal', 'paypal_reference' => Str::uuid()->toString()])->save();

            return $payment;
        }, 3);

        if ($payment->processing_at !== null) {
            $this->capture($payment);

            return route('patientBilling.own');
        }
        if (is_string($payment->approval_url)) {
            return $payment->approval_url;
        }

        $order = $this->api->createOrder(
            $payment->paypal_reference,
            $this->amount($payment),
            route('carePackages.payments.paypalReturn', $payment),
            route('patientBilling.own'),
            'Abono de paquete Amada Vida',
        );
        $id = $order['id'] ?? null;
        foreach ((array) ($order['links'] ?? []) as $link) {
            $url = data_get($link, 'href');
            if (is_string($id) && preg_match('/^[A-Z0-9-]{1,64}$/D', $id) === 1 && is_string($url)
                && in_array(data_get($link, 'rel'), ['approve', 'payer-action'], true)
                && parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === 'www.sandbox.paypal.com'
                && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_PORT) === null) {
                $payment->newQuery()->whereKey($payment->id)->whereNull('paypal_order')->whereNull('cancelled_at')
                    ->update(['paypal_order' => $id, 'approval_url' => $url]);

                return $payment->refresh()->approval_url ?? route('patientBilling.own');
            }
        }

        throw ValidationException::withMessages(['paypal' => 'PayPal no devolvió un enlace de aprobación válido.']);
    }

    public function capture(CarePackagePayment $payment, ?string $token = null): void
    {
        if ($payment->confirmed_at !== null || $payment->cancelled_at !== null) {
            return;
        }
        abort_unless(is_string($payment->paypal_order) && ($token === null || $payment->paypal_order === $token), 404);
        $order = $this->api->order($payment->paypal_order);
        $unit = data_get($order, 'purchase_units.0');
        if (($order['id'] ?? null) !== $payment->paypal_order
            || data_get($unit, 'custom_id') !== $payment->paypal_reference
            || ! $this->matchesAmount(data_get($unit, 'amount'), $payment)) {
            throw ValidationException::withMessages(['paypal' => 'La orden no corresponde al abono.']);
        }

        $capture = data_get($unit, 'payments.captures.0');
        if (is_array($capture)) {
            $this->applyCapture($payment, $capture);

            return;
        }
        if (($order['status'] ?? null) !== 'APPROVED') {
            return;
        }

        $claimed = $payment->newQuery()->whereKey($payment->id)->whereNull('cancelled_at')->whereNull('confirmed_at')
            ->update(['processing_at' => now()]);
        if ($claimed === 1) {
            $captured = $this->api->capture($payment->paypal_order, (string) $payment->paypal_reference);
            $capture = data_get($captured, 'purchase_units.0.payments.captures.0');
            if (is_array($capture)) {
                $this->applyCapture($payment, $capture);
            }
        }
    }

    /** @param array<string, mixed> $capture */
    public function applyCapture(CarePackagePayment $payment, array $capture): void
    {
        $id = $capture['id'] ?? null;
        $status = $capture['status'] ?? null;
        if (! is_string($id) || preg_match('/^[A-Z0-9-]{1,64}$/D', $id) !== 1
            || ! $this->matchesAmount($capture['amount'] ?? null, $payment)
            || ! in_array($status, ['COMPLETED', 'PENDING', 'DENIED', 'DECLINED'], true)) {
            throw ValidationException::withMessages(['paypal' => 'La captura no coincide con el abono.']);
        }

        DB::transaction(function () use ($payment, $id, $status): void {
            CarePackage::query()->whereKey($payment->care_package_id)->lockForUpdate()->firstOrFail();
            $current = CarePackagePayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($current->paypal_capture !== null && $current->paypal_capture !== $id) {
                throw ValidationException::withMessages(['paypal' => 'El abono ya tiene una captura diferente.']);
            }
            if ($current->confirmed_at !== null || $current->cancelled_at !== null) {
                return;
            }

            $current->forceFill([
                'paypal_capture' => $id,
                'processing_at' => now(),
                'confirmed_at' => $status === 'COMPLETED' ? now() : null,
                'cancelled_at' => in_array($status, ['DENIED', 'DECLINED'], true) ? now() : null,
            ])->save();
        }, 3);
    }

    private function amount(CarePackagePayment $payment): string
    {
        return number_format($payment->amount_cents / 100, 2, '.', '');
    }

    private function matchesAmount(mixed $amount, CarePackagePayment $payment): bool
    {
        return data_get($amount, 'currency_code') === 'USD'
            && PayPalApi::amount(data_get($amount, 'value')) === $this->amount($payment);
    }
}
