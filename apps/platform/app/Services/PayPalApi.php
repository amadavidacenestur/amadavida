<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class PayPalApi
{
    private const string BASE_URL = 'https://api-m.sandbox.paypal.com';

    private const string UNAVAILABLE = 'PayPal no está disponible en este momento. Intenta nuevamente.';

    private ?string $token = null;

    public static function configured(): bool
    {
        return config('services.paypal.checkout_enabled') === true
            && config('services.paypal.mode') === 'sandbox'
            && filled(config('services.paypal.client_id'))
            && filled(config('services.paypal.client_secret'));
    }

    public static function amount(mixed $amount): ?string
    {
        if (! is_string($amount) || preg_match('/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D', $amount) !== 1) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');
        $decimal = $whole.'.'.str_pad($fraction, 2, '0');

        return $decimal === '0.00' ? null : $decimal;
    }

    /** @return array<string, mixed> */
    public function createOrder(string $reference, string $amount, string $returnUrl, string $cancelUrl, string $description = 'Sesión Amada Vida'): array
    {
        return $this->send('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => $reference,
                'description' => $description,
                'amount' => ['currency_code' => 'USD', 'value' => $amount],
            ]],
            'payment_source' => [
                'paypal' => ['experience_context' => [
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => $returnUrl,
                    'cancel_url' => $cancelUrl,
                ]],
            ],
        ], $reference);
    }

    /** @return array<string, mixed> */
    public function order(string $orderId): array
    {
        return $this->send('GET', '/v2/checkout/orders/'.rawurlencode($orderId));
    }

    /** @return array<string, mixed> */
    public function capture(string $orderId, string $reference): array
    {
        return $this->send('POST', '/v2/checkout/orders/'.rawurlencode($orderId).'/capture', null, 'c'.str_replace('-', '', $reference));
    }

    /** @param array<string, mixed> $payload */
    public function verifyWebhook(array $payload, string $event): bool
    {
        // Preserve the exact webhook event as received for signature verification.
        $body = substr(json_encode($payload, JSON_THROW_ON_ERROR), 0, -1).',"webhook_event":'.$event.'}';

        return ($this->send('POST', '/v1/notifications/verify-webhook-signature', $body)['verification_status'] ?? null) === 'SUCCESS';
    }

    /** @param array<string, mixed>|string|null $body
     * @return array<string, mixed>
     */
    private function send(string $method, string $path, array|string|null $body = null, ?string $requestId = null): array
    {
        try {
            $request = $this->request()->withToken($this->accessToken());
            if ($requestId !== null) {
                $request = $request->withHeaders(['PayPal-Request-Id' => $requestId, 'Prefer' => 'return=representation']);
            }

            if ($method === 'GET') {
                return $this->json($request->get($path));
            }

            return $this->json(is_array($body)
                ? $request->post($path, $body)
                : $request->withBody($body ?? '{}', 'application/json')->post($path));
        } catch (ConnectionException) {
            throw new ServiceUnavailableHttpException(null, self::UNAVAILABLE);
        }
    }

    private function accessToken(): string
    {
        if ($this->token !== null) {
            return $this->token;
        }

        if (! self::configured()) {
            throw new ServiceUnavailableHttpException(null, self::UNAVAILABLE);
        }

        $response = $this->request()->asForm()
            ->withBasicAuth(config()->string('services.paypal.client_id'), config()->string('services.paypal.client_secret'))
            ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        $token = $this->json($response)['access_token'] ?? null;
        if (! is_string($token) || $token === '') {
            throw new ServiceUnavailableHttpException(null, self::UNAVAILABLE);
        }

        return $this->token = $token;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15);
    }

    /** @return array<string, mixed> */
    private function json(Response $response): array
    {
        $payload = $response->json();
        if (! $response->successful() || ! is_array($payload)) {
            throw new ServiceUnavailableHttpException(null, self::UNAVAILABLE);
        }

        return $payload;
    }
}
