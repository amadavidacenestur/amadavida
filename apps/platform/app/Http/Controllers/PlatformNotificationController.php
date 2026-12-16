<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Consent;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\CarePackagePaymentReminder;
use App\Notifications\ConsentAssigned;
use App\Notifications\ConsentSubmitted;
use App\Notifications\FirstContactReceived;
use App\Notifications\IntakeContinuing;
use App\Notifications\IntakeReferred;
use App\Notifications\PlatformPush;
use App\Notifications\TherapeuticActivityAssigned;
use App\Services\PlatformNotices;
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
                        ConsentSubmitted::TYPE => 'Consentimiento firmado recibido',
                        ConsentAssigned::REVIEWED => 'Consentimiento revisado',
                        ConsentAssigned::TYPE => 'Nuevo consentimiento por entregar',
                        AppointmentActivity::CANCELLED => $user->role === UserRole::Assistant ? 'Cita cancelada · revisar pago' : 'Cita cancelada',
                        AppointmentActivity::RESCHEDULED => 'Cita reprogramada',
                        AppointmentActivity::CREATED => 'Nueva cita en la agenda',
                        AppointmentActivity::TRANSFER_RECEIVED => 'Comprobante recibido para confirmar',
                        AppointmentActivity::CLIENT_REFERRED => 'Paciente derivado a otro profesional',
                        AppointmentConfirmed::TYPE => $user->role === UserRole::Professional ? 'Cita confirmada en tu agenda' : 'Cita confirmada',
                        CarePackagePaymentReminder::TYPE => 'Pago de paquete pendiente',
                        TherapeuticActivityAssigned::TYPE => ($notification->data['count'] ?? 1) > 1
                            ? 'Nuevas actividades terapéuticas' : 'Nueva actividad terapéutica',
                        IntakeContinuing::TYPE => 'Continuar la atención: crear perfil del paciente',
                        IntakeReferred::TYPE => 'Entrevista inicial derivada a otro profesional',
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
        $user = $this->user($request);
        $entry = $user->notifications()->findOrFail($notification);
        $entry->markAsRead();

        if ($user->role === UserRole::Applicant && $entry->type === CarePackagePaymentReminder::TYPE) {
            return to_route('patientBilling.own');
        }

        if ($user->role === UserRole::Applicant && $entry->type === TherapeuticActivityAssigned::TYPE) {
            return to_route('therapeuticActivities.own');
        }

        if (($user->role === UserRole::Applicant && in_array($entry->type, [ConsentAssigned::TYPE, ConsentAssigned::REVIEWED], true))
            || ($user->role === UserRole::Professional && $entry->type === ConsentSubmitted::TYPE)) {
            $id = $entry->data['consent_id'] ?? null;
            if (is_int($id) && Consent::query()->whereKey($id)
                ->whereIn('client_id', User::query()->select('id')
                    ->when($user->role === UserRole::Applicant,
                        fn ($clients) => $clients->whereKey($user->id),
                        fn ($clients) => $clients->where('assigned_professional_id', $user->id)))
                ->exists()) {
                return to_route('consents.show', ['consent' => $id]);
            }
        }

        if ($user->role === UserRole::Assistant && in_array($entry->type, [FirstContactReceived::TYPE, IntakeContinuing::TYPE, IntakeReferred::TYPE], true)) {
            $id = $entry->data['intake_request_id'] ?? null;

            if (is_int($id) && IntakeRequest::query()->whereKey($id)->exists()) {
                return to_route('intake.show', $id);
            }
        }

        if (in_array($entry->type, [AppointmentConfirmed::TYPE, AppointmentActivity::CREATED, AppointmentActivity::TRANSFER_RECEIVED, AppointmentActivity::CANCELLED, AppointmentActivity::RESCHEDULED], true)) {
            $id = $entry->data[$entry->type === AppointmentConfirmed::TYPE ? 'appointment_id' : 'record_id'] ?? null;
            if (is_int($id) && Appointment::query()->whereKey($id)
                ->when($user->role === UserRole::Professional, fn ($query) => $query->where('professional_id', $user->id))
                ->when($user->role === UserRole::Applicant, fn ($query) => $query->where('client_id', $user->id))
                ->exists()) {
                return to_route($user->role === UserRole::Applicant ? 'agenda.showAppointment' : 'agenda.showInternalAppointment', [
                    'appointment' => $id,
                    ...($entry->type === AppointmentActivity::TRANSFER_RECEIVED ? ['from' => 'payments'] : []),
                ]);
            }
        }

        if ($entry->type === AppointmentActivity::CLIENT_REFERRED) {
            $id = $entry->data['record_id'] ?? null;
            if (is_int($id) && $user->role === UserRole::Assistant
                && User::query()->whereKey($id)->where('role', UserRole::Applicant->value)->exists()) {
                return to_route('staff.showClient', $id);
            }
            if ($user->role === UserRole::Professional) {
                return to_route('agenda.internalAppointments', ['request' => 1]);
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
        $user = $this->user($request);

        return Inertia::render('settings/Notifications', [
            ...PlatformNotices::deviceSettings($user),
            'pushTestStatus' => $request->session()->get('push_test_status'),
            'hasInbox' => in_array($user->role, [UserRole::Assistant, UserRole::Professional, UserRole::Applicant], true),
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

                $host = is_array($endpoint) ? ($endpoint['host'] ?? '') : '';

                if (
                    ! is_array($endpoint) ||
                    (! in_array($host, $hosts, true) && ! str_ends_with($host, '.web.push.apple.com')) ||
                    isset($endpoint['user']) ||
                    isset($endpoint['fragment']) ||
                    ($endpoint['port'] ?? 443) !== 443
                ) {
                    $fail('Este proveedor de notificaciones no es compatible.');
                }
            }],
            'keys.p256dh' => ['required', 'string', 'regex:/^B[A-Za-z0-9_-]{86}$/D'],
            'keys.auth' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}$/D'],
            'from_dashboard' => ['sometimes', 'boolean'],
        ]);

        $user = $this->user($request);
        $user->updatePushSubscription($details['endpoint'], $details['keys']['p256dh'], $details['keys']['auth'], 'aes128gcm');
        $this->forgetDevice($request, $details['endpoint']);
        $request->session()->put(self::PUSH_ENDPOINT_SESSION_KEY, $details['endpoint']);

        return to_route($request->boolean('from_dashboard') ? 'dashboard' : 'notifications.settings');
    }

    public function testPush(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        if (! PlatformPush::configured() || ! $user->pushSubscriptions()->exists()) {
            return to_route('notifications.settings')->withErrors(['pushTest' => 'Activa las notificaciones en un dispositivo para enviar una prueba.']);
        }

        $user->notify(new PlatformPush(test: true));

        return to_route('notifications.settings')->with('push_test_status', 'Prueba solicitada. Revisa los avisos de tus dispositivos registrados.');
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
