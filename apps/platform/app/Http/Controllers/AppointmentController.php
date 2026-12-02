<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentPayPalPayment;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\AppointmentTransfers;
use App\Services\PayPalApi;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class AppointmentController extends Controller
{
    public function dashboard(Request $request): HttpResponse
    {
        $user = $this->actor($request);
        $clientDashboard = null;

        if ($user->role === UserRole::Applicant) {
            $appointments = Appointment::query()->where('client_id', $user->id);
            $upcoming = (clone $appointments)->where('status', Appointment::CONFIRMED)
                ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();
            $pending = (clone $appointments)->blocking()->whereIn('status', [Appointment::HELD, Appointment::REGISTERED])
                ->withExists('transfer')->orderByRaw('case when held_until is null then 1 else 0 end')
                ->orderBy('held_until')->orderBy('starts_at')->limit(5)->get();

            $clientDashboard = [
                'professional' => User::query()->where('role', UserRole::Professional->value)
                    ->whereKey($user->assigned_professional_id)->value('name'),
                'upcoming' => $this->present(array_values($upcoming->all()), true),
                'pending' => $this->present(array_values($pending->all()), true),
            ];

            Inertia::encryptHistory();
        }

        $response = Inertia::render('Dashboard', ['clientDashboard' => $clientDashboard])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function refer(Request $request, Appointment $appointment): RedirectResponse
    {
        $professional = $this->actor($request);
        abort_unless($professional->role === UserRole::Professional
            && $appointment->professional_id === $professional->id
            && $appointment->intake_request_id === null
            && $appointment->client_id !== null, 404);

        $data = $request->validate([
            'target_professional_id' => [
                'required',
                'integer',
                Rule::notIn([$professional->id]),
                Rule::exists('users', 'id')->where('role', UserRole::Professional->value),
            ],
        ], ['target_professional_id.*' => 'Selecciona otro profesional para la derivación.']);

        DB::transaction(function () use ($appointment, $professional, $data): void {
            $client = User::query()->where('role', UserRole::Applicant->value)
                ->whereKey($appointment->client_id)->lockForUpdate()->firstOrFail();
            abort_unless($client->assigned_professional_id === $professional->id, 404);
            $client->forceFill(['assigned_professional_id' => (int) $data['target_professional_id']])->save();
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cliente derivado. Las citas existentes conservan su profesional.']);

        return to_route('agenda.showInternalAppointment', $appointment);
    }

    public function index(Request $request, AppointmentAvailability $availability): Response
    {
        $user = $this->actor($request);
        $customer = $user->role === UserRole::Applicant;
        $data = $request->validate([
            'intake_request_id' => [$user->role === UserRole::Assistant ? 'nullable' : 'exclude', 'integer', 'exists:intake_requests,id'],
            'client_id' => [
                $user->role === UserRole::Assistant ? 'nullable' : 'exclude',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Applicant->value),
            ],
            'date' => [$customer ? 'required_if:consult,1' : 'sometimes', 'nullable', 'date_format:Y-m-d'],
            'professional_id' => [
                $customer ? 'exclude' : 'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Professional->value),
            ],
        ], [
            'date.*' => 'Selecciona una fecha válida para consultar.',
            'professional_id.*' => 'Selecciona un profesional válido.',
        ]);

        $intake = isset($data['intake_request_id']) ? IntakeRequest::query()->findOrFail((int) $data['intake_request_id']) : null;
        $requesting = $intake !== null || $request->boolean('request') || ($customer && $request->boolean('consult'));
        $now = CarbonImmutable::now(AppointmentAvailability::TIMEZONE);
        $date = isset($data['date'])
            ? CarbonImmutable::parse($data['date'], AppointmentAvailability::TIMEZONE)->startOfDay()
            : ($customer ? $now->addHours(48) : $now)->startOfDay();
        $professionalId = match ($user->role) {
            UserRole::Professional => $user->id,
            UserRole::Applicant => $user->assigned_professional_id,
            default => (int) ($data['professional_id'] ?? 0),
        };
        $professional = User::query()->where('role', UserRole::Professional->value)->find($professionalId);
        $appointments = Appointment::query()
            ->when($customer || $user->role === UserRole::Assistant, fn ($query) => $query->withExists([
                'transfer',
                'transfer as pdf_receipt_exists' => fn ($transfer) => $transfer->where('receipt_path', 'like', '%.pdf'),
                'paypalPayment as paypal_in_progress' => fn ($payment) => $payment->whereIn('status', [
                    AppointmentPayPalPayment::PROCESSING,
                    AppointmentPayPalPayment::PENDING,
                    AppointmentPayPalPayment::COMPLETED,
                ]),
                'transfer as receipt_exists' => fn ($transfer) => $transfer->whereNotNull('receipt_path')->where('receipt_path', '!=', ''),
            ]))
            ->when($customer, fn ($query) => $query->where('client_id', $user->id),
                fn ($query) => $query
                    ->when($professionalId > 0, fn ($query) => $query->where('professional_id', $professionalId))
                    ->when($user->role === UserRole::Professional || isset($data['date']), fn ($query) => $query
                        ->where('starts_at', '>=', $date->utc())
                        ->where('starts_at', '<', $date->addDay()->utc())))
            ->orderByDesc('starts_at')->orderByDesc('id')->get();

        return Inertia::render('Appointments', [
            'mode' => $user->role->value,
            'date' => $date->toDateString(),
            'today' => $now->toDateString(),
            'availableDays' => fn () => (object) (($customer || $requesting) && $professional !== null
                ? $availability->monthDays($professional, $date, publicBooking: $customer)
                : []),
            'professionalId' => $professional?->id,
            'intake' => $intake === null ? null : [
                'id' => $intake->id,
                'name' => $intake->name,
                'price' => $this->interviewPrice(),
            ],
            'clientId' => isset($data['client_id']) ? (int) $data['client_id'] : null,
            'assignedProfessional' => $customer ? $professional?->name : null,
            'professionals' => $user->role === UserRole::Assistant ? $this->accounts(UserRole::Professional) : [],
            'clients' => $customer ? [] : $this->accounts(UserRole::Applicant),
            'slots' => ($customer || $requesting) && $professional !== null ? array_map(fn (array $slot): array => [
                'start' => $slot['start']->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
                'end' => $slot['end']->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            ], $availability->slots($professional, $date, publicBooking: $customer)) : [],
            'appointments' => $this->present(array_values($appointments->all()), $customer, $user->role === UserRole::Assistant),
            'requesting' => $requesting,
        ]);
    }

    public function show(Request $request, Appointment $appointment): HttpResponse
    {
        $user = $this->actor($request);
        abort_unless(match ($user->role) {
            UserRole::Applicant => $appointment->client_id === $user->id,
            UserRole::Professional => $appointment->professional_id === $user->id,
            UserRole::Assistant => true,
            default => false,
        }, 404);

        $assistant = $user->role === UserRole::Assistant;
        $customer = $user->role === UserRole::Applicant;
        $transfer = $assistant || $customer ? $appointment->transfer()->first() : null;
        $paypal = $assistant || $customer ? $appointment->paypalPayment()->first() : null;
        $paypalAmount = $paypal->amount ?? PayPalApi::amount(config('appointments.session_price_usd'));
        $fromPayments = $assistant && $request->query('from') === 'payments';
        $canRefer = $user->role === UserRole::Professional
            && $appointment->intake_request_id === null
            && User::query()->whereKey($appointment->client_id)
                ->where('assigned_professional_id', $user->id)->exists();
        $appointmentDetails = $this->present([$appointment], $customer, $assistant)[0];
        $backUrl = match (true) {
            $customer => route('agenda.appointments'),
            $fromPayments => route('agenda.payments'),
            $user->role === UserRole::Professional => route('agenda.internalAppointments', ['date' => substr($appointmentDetails['starts_at'], 0, 10)]),
            default => route('agenda.internalAppointments'),
        };

        Inertia::encryptHistory();

        $response = Inertia::render('AppointmentDetails', [
            'appointment' => [
                ...$appointmentDetails,
                'reason' => $appointment->reason,
                'interview_price' => $appointment->intake_request_id === null
                    ? null : (string) $appointment->interview_price_usd,
                'has_transfer' => $transfer !== null,
                'has_receipt' => filled($transfer?->receipt_path),
                'transfer' => $transfer === null ? null : [
                    'bank' => $transfer->bank,
                    'paid_on' => $transfer->paid_on,
                    'voucher' => $transfer->voucher,
                    'has_receipt' => filled($transfer->receipt_path),
                    'is_pdf' => str_ends_with($transfer->receipt_path ?? '', '.pdf'),
                ],
                'payment_reference' => $assistant && $paypal?->applied_at === null ? $appointment->payment_reference : null,
                'payment_verified_at' => $appointment->payment_verified_at === null ? null : $this->displayDate($appointment->payment_verified_at),
            ],
            'mode' => $user->role->value,
            'backUrl' => $backUrl,
            'paypal' => [
                'enabled' => $customer && $transfer === null && $paypalAmount !== null && PayPalApi::configured(),
                'returning' => $customer && $request->boolean('paypal_return') && $paypal?->order_id !== null,
                'amount' => $paypalAmount,
                'status' => $paypal?->status,
                'applied' => $paypal?->applied_at !== null,
            ],
            'referralOptions' => $canRefer
                ? array_values(array_filter($this->accounts(UserRole::Professional), fn (array $account): bool => $account['id'] !== $user->id)) : [],
            'openPaymentForm' => ($customer || ($assistant && $appointment->intake_request_id !== null))
                && $transfer === null && $request->boolean('register_payment'),
            'backLabel' => match (true) {
                $customer => 'Mis citas',
                $fromPayments => 'Pagos',
                default => 'Citas',
            },
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function store(Request $request, AppointmentAvailability $availability, AppointmentTransfers $transfers): RedirectResponse
    {
        $user = $this->actor($request);
        $customer = $user->role === UserRole::Applicant;
        $confirmPayment = $request->boolean('confirm_payment');
        abort_if($confirmPayment && $user->role !== UserRole::Assistant, 403);
        $interview = $user->role === UserRole::Assistant && $request->filled('intake_request_id');
        $data = $request->validate([
            'intake_request_id' => [$interview ? 'required' : 'exclude', 'integer'],
            'professional_id' => [$customer || $user->role === UserRole::Professional ? 'exclude' : 'required', 'integer'],
            'client_id' => [$customer || $interview ? 'exclude' : 'required', 'integer'],
            'confirm_payment' => ['sometimes', 'boolean'],
            'reason' => [$interview ? 'exclude' : 'required', 'string', 'max:1000'],
            'starts_at' => ['required', 'date_format:'.AppointmentAvailability::LOCAL_FORMAT],
        ], [
            'professional_id.*' => 'Selecciona un profesional.',
            'client_id.*' => 'Selecciona un cliente.',
            'reason.required' => 'Escribe un motivo para la sesión.',
            'reason.*' => 'El motivo debe tener hasta 1000 caracteres.',
            'starts_at.*' => 'Selecciona una fecha y hora de inicio válidas.',
        ]);

        $interviewPrice = $interview ? $this->interviewPrice() : null;
        if ($interview && $interviewPrice === null) {
            throw ValidationException::withMessages(['intake_request_id' => 'La tarifa de la entrevista no está disponible.']);
        }

        $confirmPayment = $confirmPayment && $interviewPrice !== '0.00';
        $transfer = $confirmPayment ? $transfers->validate($request, receiptRequired: false) : null;

        $professionalId = match ($user->role) {
            UserRole::Professional => $user->id,
            UserRole::Applicant => $user->assigned_professional_id,
            default => (int) $data['professional_id'],
        };

        if ($professionalId === null) {
            throw ValidationException::withMessages(['professional_id' => 'Tu primera cita debe ser coordinada por Amada Vida.']);
        }
        $clientId = $interview ? null : ($customer ? $user->id : (int) $data['client_id']);
        $intakeId = $interview ? (int) $data['intake_request_id'] : null;
        $localStart = CarbonImmutable::parse($data['starts_at'], AppointmentAvailability::TIMEZONE);
        $start = $localStart->utc();

        $create = function (?string $receiptPath) use ($data, $customer, $professionalId, $clientId, $localStart, $start, $user, $availability, $transfer, $intakeId, $interviewPrice): void {
            $intake = $intakeId === null ? null : IntakeRequest::query()->whereKey($intakeId)->lockForUpdate()->firstOrFail();
            if ($intake !== null && Appointment::query()->where('intake_request_id', $intake->id)->blocking()->exists()) {
                throw ValidationException::withMessages(['intake_request_id' => 'Esta solicitud ya tiene una entrevista agendada o apartada.']);
            }

            // Each creation shares locks with any competing appointment for either account.
            $accounts = User::query()->whereKey($clientId === null ? [$professionalId] : [$professionalId, $clientId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $professional = $accounts->get($professionalId);
            if ($professional?->role !== UserRole::Professional) {
                throw ValidationException::withMessages(['professional_id' => 'Selecciona un profesional válido.']);
            }
            $client = $clientId === null ? null : $accounts->get($clientId);
            if ($clientId !== null && $client?->role !== UserRole::Applicant) {
                throw ValidationException::withMessages(['client_id' => 'Selecciona un cliente válido.']);
            }

            if ($client !== null && ($customer || $client->assigned_professional_id !== null)
                && $client->assigned_professional_id !== $professionalId) {
                throw ValidationException::withMessages(['professional_id' => 'La cita debe agendarse con el profesional asignado al cliente.']);
            }

            $end = null;
            foreach ($availability->slots($professional, $localStart->startOfDay(), publicBooking: $customer) as $slot) {
                if ($slot['start']->eq($start)) {
                    $end = $slot['end'];
                    break;
                }
            }
            if ($end === null) {
                throw ValidationException::withMessages(['starts_at' => 'Selecciona un horario disponible dentro de las franjas del profesional.']);
            }

            if ($availability->overlaps($professionalId, $clientId, $start, $end)) {
                throw ValidationException::withMessages(['starts_at' => 'El horario se cruza con otra cita del profesional o del cliente.']);
            }

            $appointment = Appointment::query()->make([
                'professional_id' => $professionalId,
                'client_id' => $clientId,
                'created_by' => $user->id,
                'starts_at' => $start,
                'reason' => $intake === null ? $data['reason'] : 'Entrevista inicial',
                'intake_request_id' => $intake?->id,
                'interview_price_usd' => $interviewPrice,
                'ends_at' => $end,
                'status' => match (true) {
                    $interviewPrice === '0.00' => Appointment::CONFIRMED,
                    $customer || $intake !== null => Appointment::HELD,
                    default => Appointment::REGISTERED,
                },
                'held_until' => ($customer || ($intake !== null && $interviewPrice !== '0.00'))
                    ? CarbonImmutable::now('UTC')->addHours(AppointmentAvailability::HOLD_HOURS) : null,
            ]);

            if ($transfer !== null) {
                $appointment->markPaymentConfirmed($user, $transfer['voucher']);
            }

            $appointment->save();

            if ($client !== null && $client->assigned_professional_id === null) {
                $client->forceFill(['assigned_professional_id' => $professionalId])->save();
            }

            if ($transfer !== null) {
                $appointment->transfer()->create([
                    ...$transfer,
                    'submitted_by' => $user->id,
                    'receipt_path' => $receiptPath,
                ]);
            }
        };

        if ($transfer !== null) {
            $transfers->save($request, $create);
        } else {
            DB::transaction(fn () => $create(null), 3);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match (true) {
                $confirmPayment => 'Cita y pago confirmados.',
                $interviewPrice === '0.00' => 'Entrevista inicial confirmada.',
                $interview => 'Entrevista apartada. Queda pendiente de pago durante 12 horas.',
                $customer => 'Sesión apartada. Queda pendiente de pago.',
                default => 'Cita registrada. Queda pendiente de pago.',
            },
        ]);

        if ($intakeId !== null) {
            return to_route('intake.show', $intakeId);
        }

        if ($user->role === UserRole::Assistant) {
            return to_route('agenda.internalAppointments');
        }

        return to_route($customer ? 'agenda.appointments' : 'agenda.internalAppointments', [
            'date' => $localStart->toDateString(),
            'professional_id' => $professionalId,
        ]);
    }

    public function verifyPayment(Request $request, Appointment $appointment): RedirectResponse
    {
        $assistant = $this->actor($request);
        DB::transaction(function () use ($appointment, $assistant): void {
            User::query()->whereKey($appointment->professional_id)->lockForUpdate()->firstOrFail();
            $pending = Appointment::query()->whereKey($appointment->id)->blocking()
                ->whereIn('status', [Appointment::HELD, Appointment::REGISTERED])->first();

            if ($pending === null) {
                throw ValidationException::withMessages(['voucher' => 'La cita venció o ya no tiene un pago pendiente.']);
            }

            if ($pending->hasPayPalPaymentInProgress()) {
                throw ValidationException::withMessages(['voucher' => 'Hay un pago de PayPal en curso. Consulta su estado antes de confirmar otro pago.']);
            }

            $transfer = $pending->transfer()->first();

            if ($transfer === null) {
                throw ValidationException::withMessages(['voucher' => 'Registra el pago antes de confirmar la cita.']);
            }

            $pending->markPaymentConfirmed($assistant, $transfer->voucher);
            $pending->save();
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pago confirmado. La cita quedó agendada.']);

        return back();
    }

    public function calendar(Request $request): JsonResponse
    {
        $user = $this->actor($request);
        $data = $request->validate(['month' => ['required', 'date_format:Y-m']]);
        $start = CarbonImmutable::parse($data['month'].'-01', AppointmentAvailability::TIMEZONE)->startOfDay();
        $appointments = Appointment::query()->blocking()->where('professional_id', $user->id)
            ->where('starts_at', '<', $start->addMonth()->utc())
            ->where('ends_at', '>', $start->utc())
            ->orderBy('starts_at')->get();

        return response()->json($this->present(array_values($appointments->all()), false));
    }

    private function interviewPrice(): ?string
    {
        $configured = config()->string('appointments.initial_interview_price_usd');

        return preg_match('/^0(?:\.0{1,2})?$/D', $configured) === 1 ? '0.00' : PayPalApi::amount($configured);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    /** @return list<array{id: int, name: string}> */
    private function accounts(UserRole $role): array
    {
        return array_values(User::query()->where('role', $role->value)->orderBy('name')->orderBy('id')
            ->get(['id', 'name'])->map(fn (User $account): array => ['id' => $account->id, 'name' => $account->name])->all());
    }

    /**
     * @param  list<Appointment>  $appointments
     * @return list<array{id: int, name: string, starts_at: string, ends_at: string, held_until: string|null, status: string, has_transfer: bool, has_receipt: bool, receipt_is_pdf: bool, paypal_in_progress: bool, professional_name: string|null, is_initial_interview: bool}>
     */
    private function present(array $appointments, bool $customer, bool $includeProfessional = false): array
    {
        $accounts = User::query()->whereKey(array_values(array_filter(array_map(fn (Appointment $appointment) => $customer ? $appointment->professional_id : $appointment->client_id, $appointments))))
            ->pluck('name', 'id');

        $intakeNames = IntakeRequest::query()->whereKey(array_values(array_filter(array_map(
            fn (Appointment $appointment) => $appointment->intake_request_id, $appointments
        ))))->pluck('name', 'id');

        $professionals = $includeProfessional
            ? User::query()->whereKey(array_map(fn (Appointment $appointment) => $appointment->professional_id, $appointments))->pluck('name', 'id')
            : collect();

        return array_map(fn (Appointment $appointment): array => [
            'id' => $appointment->id,
            'is_initial_interview' => $appointment->intake_request_id !== null,
            'has_transfer' => (bool) $appointment->getAttribute('transfer_exists'),
            'has_receipt' => (bool) $appointment->getAttribute('receipt_exists'),
            'receipt_is_pdf' => (bool) $appointment->getAttribute('pdf_receipt_exists'),
            'paypal_in_progress' => (bool) $appointment->getAttribute('paypal_in_progress'),
            'professional_name' => $professionals->get($appointment->professional_id),
            'name' => $customer || $appointment->intake_request_id === null
                ? $accounts->get($customer ? $appointment->professional_id : $appointment->client_id, '')
                : $intakeNames->get($appointment->intake_request_id, ''),
            'starts_at' => $this->displayDate($appointment->starts_at),
            'ends_at' => $this->displayDate($appointment->ends_at),
            'held_until' => $appointment->held_until === null ? null : $this->displayDate($appointment->held_until),
            'status' => $appointment->status === Appointment::HELD && $appointment->held_until !== null && CarbonImmutable::parse($appointment->held_until, 'UTC')->lte(CarbonImmutable::now('UTC'))
                ? 'expired' : $appointment->status,
        ], $appointments);
    }

    private function displayDate(string $date): string
    {
        return CarbonImmutable::parse($date, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT);
    }
}
