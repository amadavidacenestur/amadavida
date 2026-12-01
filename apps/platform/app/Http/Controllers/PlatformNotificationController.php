<?php

namespace App\Http\Controllers;

use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\FirstContactReceived;
use App\Notifications\PlatformPush;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;
use NotificationChannels\WebPush\PushSubscription;

class PlatformNotificationController extends Controller
{
    public const string PUSH_ENDPOINT_SESSION_KEY = 'platform_push_endpoint';

    public function index(Request $request): Response
    {
        $user = $this->user($request);

        return Inertia::render('Notifications', [
            'notifications' => fn () => $user->notifications()->latest()->paginate(20)->through(
                fn (DatabaseNotification $notification): array => [
                    'id' => $notification->id,
                    'title' => match ($notification->type) {
                        FirstContactReceived::TYPE => 'Nueva solicitud de primer contacto',
                        default => 'Notificación de Amada Vida',
                    },
                    'createdAt' => $notification->created_at?->toISOString(),
                    'read' => $notification->read_at !== null,
                ],
            ),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $entry = $this->user($request)->notifications()->findOrFail($notification);
        $entry->markAsRead();

        if ($entry->type === FirstContactReceived::TYPE) {
            $id = $entry->data['intake_request_id'] ?? null;

            if (is_int($id) && IntakeRequest::query()->whereKey($id)->exists()) {
                return to_route('intake.show', $id);
            }
        }

        return to_route('notifications.index');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->user($request)->unreadNotifications()->update(['read_at' => now()]);

        return to_route('notifications.index');
    }

    public function settings(Request $request): Response
    {
        return Inertia::render('settings/Notifications', [
            'publicKey' => PlatformPush::configured() ? config('webpush.vapid.public_key') : null,
            'subscribedDevices' => $this->user($request)->pushSubscriptions()->get(['endpoint'])
                ->map(fn (PushSubscription $subscription): string => hash('sha256', $subscription->endpoint))->values()->all(),
            'sessionDevice' => $request->session()->has(self::PUSH_ENDPOINT_SESSION_KEY),
        ]);
    }

    public function subscribe(Request $request): RedirectResponse
    {
        abort_unless(PlatformPush::configured(), 503);
        $details = $request->validate([
            'endpoint' => ['required', 'url:https', 'max:'.PushSubscription::ENDPOINT_MAX_LENGTH, function (string $attribute, mixed $value, \Closure $fail): void {
                $endpoint = is_string($value) ? parse_url($value) : false;
                $hosts = [
                    'fcm.googleapis.com',
                    'updates.push.services.mozilla.com',
                    'web.push.apple.com',
                ];

                if (
                    ! is_array($endpoint) ||
                    ! in_array($endpoint['host'] ?? '', $hosts, true) ||
                    isset($endpoint['user']) ||
                    isset($endpoint['fragment']) ||
                    ($endpoint['port'] ?? 443) !== 443
                ) {
                    $fail('Este proveedor de notificaciones no es compatible.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'regex:/^B[A-Za-z0-9_-]{86}$/D'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
        ]);

        $user = $this->user($request);
        $user->updatePushSubscription($details['endpoint'], $details['keys']['p256dh'], $details['keys']['auth'], 'aes128gcm');
        $this->forgetDevice($request, $details['endpoint']);
        $request->session()->put(self::PUSH_ENDPOINT_SESSION_KEY, $details['endpoint']);

        return to_route('notifications.settings');
    }

    public function unsubscribe(Request $request): RedirectResponse
    {
        $details = $request->validate(['endpoint' => ['nullable', 'string', 'max:'.PushSubscription::ENDPOINT_MAX_LENGTH]]);
        if (isset($details['endpoint'])) {
            $this->user($request)->deletePushSubscription($details['endpoint']);
        }
        $this->forgetDevice($request);

        return to_route('notifications.settings');
    }

    private function forgetDevice(Request $request, ?string $keep = null): void
    {
        $endpoint = $request->session()->pull(self::PUSH_ENDPOINT_SESSION_KEY);

        if (is_string($endpoint) && $endpoint !== $keep) {
            $this->user($request)->deletePushSubscription($endpoint);
        }
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
