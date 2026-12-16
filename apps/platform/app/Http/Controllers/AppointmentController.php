<?php

namespace App\Http\Controllers;

use App\Enums\InterviewOutcome;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\AppointmentPayPalPayment;
use App\Models\CarePackage;
use App\Models\Consent;
use App\Models\IntakeRequest;
use App\Models\TherapeuticActivity;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\IntakeContinuing;
use App\Notifications\IntakeReferred;
use App\Services\AppointmentAvailability;
use App\Services\AppointmentTransfers;
use App\Services\PayPalApi;
use App\Services\PlatformNotices;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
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
        $professionalDashboard = null;
        $assistantDashboard = null;

        if ($user->role === UserRole::Applicant) {
            $appointments = Appointment::query()->where('client_id', $user->id);
            $upcoming = (clone $appointments)->where('status', Appointment::CONFIRMED)
                ->where('starts_at', '>=', now())->orderBy('starts_at')->limit(5)->get();
            $pending = (clone $appointments)->awaitingPayment()
                ->where(fn (Builder $query) => $query->whereIn('status', [Appointment::HELD, Appointment::REGISTERED, Appointment::PAYMENT_PENDING])
                    ->orWhere('attendance', Appointment::ATTENDED))
                ->withExists('transfer')->orderByRaw('case when held_until is null then 1 else 0 end')
                ->orderBy('held_until')->orderBy('starts_at')->limit(5)->get();

            $activePackage = CarePackage::query()->withinValidity()
                ->whereHas('clinicalRecord', fn ($query) => $query->where('patient_id', $user->id))
                ->withCount(['coveredAppointments', 'completedAppointments'])->latest('id')->get()
                ->first(fn (CarePackage $package): bool => $package->completed_appointments_count < $package->session_count);

            $minimumAdvance = $activePackage === null ? 0 : intdiv($activePackage->price_cents + 1, 2);
            $confirmedPayments = $activePackage?->payments()->whereNotNull('confirmed_at')
                ->whereNull('cancelled_at')->sum('amount_cents') ?? 0;

            $clientDashboard = [
                'professional' => User::query()->where('role', UserRole::Professional->value)
                    ->whereKey($user->assigned_professional_id)->value('name'),
                'activeCarePackage' => $activePackage === null ? null : [
                    'sessions' => $activePackage->session_count,
                    'expiresOn' => $activePackage->expires_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                    'completed' => $activePackage->completed_appointments_count,
                    'available' => $activePackage->session_count - $activePackage->covered_appointments_count,
                    'discountConfirmed' => $activePackage->discount_confirmed,
                    'minimumAdvance' => number_format($minimumAdvance / 100, 2, '.', ''),
                    'requiresMinimumAdvance' => $activePackage->discount_confirmed === null && $confirmedPayments < $minimumAdvance,
                ],
                'pendingActivities' => TherapeuticActivity::query()->where('patient_id', $user->id)
                    ->whereNull('completed_at')->orderByRaw('case when due_on is null then 1 else 0 end')
                    ->orderBy('due_on')->latest('id')->limit(5)->get()
                    ->map(fn (TherapeuticActivity $activity): array => [
                        'id' => $activity->id,
                        'title' => $activity->title,
                        'dueOn' => $activity->due_on?->toDateString(),
                        'hasProgress' => filled($activity->progress),
                    ]),
                'pendingConsents' => Consent::query()->where('client_id', $user->id)->whereNull('submitted_at')->count(),
                'upcoming' => $this->present(array_values($upcoming->all()), true),
                'pending' => $this->present(array_values($pending->all()), true),
            ];

        }

        if ($user->role === UserRole::Professional) {
            $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->startOfDay();
            $tomorrow = $today->addDay()->utc();
            $appointments = Appointment::query()->where('professional_id', $user->id);
            $todayAppointments = (clone $appointments)->blocking()
                ->where('starts_at', '>=', $today->utc())->where('starts_at', '<', $tomorrow)
                ->orderBy('starts_at')->get();
            $upcoming = (clone $appointments)->whereIn('status', Appointment::SCHEDULED_STATUSES)
                ->where('starts_at', '>=', $tomorrow)->orderBy('starts_at')->limit(5)->get();
            $toConclude = (clone $appointments)->whereNotNull('intake_request_id')
                ->whereNull('interview_outcome')->where('status', Appointment::CONFIRMED)
                ->where('starts_at', '<=', now())->orderBy('starts_at')->get();

            $completedActivities = TherapeuticActivity::query()
                ->whereHas('patient', fn ($query) => $query->where('role', UserRole::Applicant->value)
                    ->where('assigned_professional_id', $user->id))
                ->whereNotNull('completed_at')->with('patient:id,name')
                ->select('patient_id')
                ->selectRaw('count(*) as completed_count, sum(case when reviewed_at is null then 1 else 0 end) as pending_count')
                ->groupBy('patient_id')->orderByDesc('pending_count')->orderByDesc('patient_id')->get();

            $professionalDashboard = [
                'name' => $user->name,
                'availabilityConfigured' => array_filter($user->availability_schedule['days'] ?? []) !== []
                    || array_filter(array_column($user->availability_schedule['settings']['exceptions'] ?? [], 'ranges')) !== [],
                'date' => $today->toDateString(),
                'today' => $this->present(array_values($todayAppointments->all()), false),
                'upcoming' => $this->present(array_values($upcoming->all()), false),
                'toConclude' => $this->present(array_values($toConclude->all()), false),
                'completedActivities' => $completedActivities->map(fn (TherapeuticActivity $activity): array => [
                    'patientId' => $activity->patient_id,
                    'name' => $activity->patient?->name,
                    'completed' => (int) $activity->getAttribute('completed_count'),
                    'pending' => (int) $activity->getAttribute('pending_count'),
                ]),
            ];
        }

        if ($user->role === UserRole::Assistant) {
            $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->startOfDay();
            $todayAppointments = Appointment::query()->blocking()->withExists('transfer')
                ->where('starts_at', '>=', $today->utc())->where('starts_at', '<', $today->addDay()->utc())
                ->orderBy('starts_at')->get();
            $pendingPayments = Appointment::query()->awaitingPayment()
                ->whereHas('transfer')->withExists('transfer')->orderBy('starts_at')->limit(5)->get();
            $pendingIntakes = IntakeRequest::query()->whereNull('discarded_at')
                ->whereDoesntHave('interviews', fn ($query) => $query->whereNotNull('client_id'))
                ->where(fn ($query) => $query->whereDoesntHave('activeInterview')
                    ->orWhereHas('activeInterview', fn ($interview) => $interview->whereIn('interview_outcome', [
                        InterviewOutcome::ContinueCare->value,
                        InterviewOutcome::Refer->value,
                    ])))
                ->with('activeInterview:id,intake_request_id,interview_outcome')
                ->orderBy('id')->limit(5)->get(['id', 'name', 'created_at']);

            $expiringPackages = CarePackage::query()->withinValidity()
                ->whereBetween('expires_at', [now('UTC'), now('UTC')->addDays(5)])
                ->with(['clinicalRecord.patient', 'payments'])
                ->withCount('completedAppointments')->orderBy('expires_at')->get()
                ->map(function (CarePackage $package): array {
                    $paid = (int) $package->payments->whereNull('cancelled_at')->whereNotNull('confirmed_at')->sum('amount_cents');
                    $remaining = $package->payableLimitCents($package->completed_appointments_count) - $paid;

                    return [
                        'id' => $package->id,
                        'patient' => $package->clinicalRecord?->patient?->name,
                        'patientId' => $package->clinicalRecord?->patient_id,
                        'expiresOn' => $package->expires_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                        'remaining' => $remaining,
                    ];
                })->filter(fn (array $package): bool => $package['remaining'] > 0 && $package['patient'] !== null)->values();

            $assistantDashboard = [
                'expiringPackages' => $expiringPackages,
                'name' => $user->name,
                'date' => $today->toDateString(),
                'today' => $this->present(array_values($todayAppointments->all()), false, true),
                'pendingPayments' => $this->present(array_values($pendingPayments->all()), false, true),
                'pendingIntakes' => $pendingIntakes->map(fn (IntakeRequest $intake): array => [
                    'id' => $intake->id,
                    'name' => $intake->name,
                    'receivedAt' => $intake->created_at === null ? null : $this->displayDate($intake->created_at->toDateTimeString()),
                    'outcome' => $intake->activeInterview?->interview_outcome?->value,
                ])->all(),
            ];
        }

        if ($clientDashboard !== null || $professionalDashboard !== null || $assistantDashboard !== null) {
            Inertia::encryptHistory();
        }

        $response = Inertia::render('Dashboard', [
            'administratorDashboard' => fn () => $user->role === UserRole::Administrator ? $this->administratorStatistics() : null,
            'pushDevice' => fn () => PlatformNotices::deviceSettings($user),
            'clientDashboard' => $clientDashboard,
            'professionalDashboard' => $professionalDashboard,
            'assistantDashboard' => $assistantDashboard,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return array{assistants: int, professionals: int, clients: int, pendingInvitations: int, recentIntakes: int, recentAppointments: int, recentConfirmedAppointments: int} */
    private function administratorStatistics(): array
    {
        $roles = [UserRole::Assistant->value, UserRole::Professional->value, UserRole::Applicant->value];
        $accounts = User::query()->whereIn('role', $roles)
            ->selectRaw('role, COUNT(*) as total, COUNT(email_verified_at) as verified')
            ->groupBy('role')->toBase()->get()->keyBy('role');
        $now = CarbonImmutable::now(AppointmentAvailability::TIMEZONE);
        $period = [$now->subDays(30)->utc(), $now->utc()];
        $appointments = Appointment::query()->whereBetween('created_at', $period);

        return [
            'assistants' => (int) ($accounts->get(UserRole::Assistant->value)->total ?? 0),
            'professionals' => (int) ($accounts->get(UserRole::Professional->value)->total ?? 0),
            'clients' => (int) ($accounts->get(UserRole::Applicant->value)->total ?? 0),
            'pendingInvitations' => (int) $accounts->sum(fn ($group) => $group->total - $group->verified),
            'recentIntakes' => IntakeRequest::query()->whereBetween('created_at', $period)->count(),
            'recentAppointments' => (clone $appointments)->count(),
            'recentConfirmedAppointments' => $appointments->where('status', Appointment::CONFIRMED)->count(),
        ];
    }

    public function refer(Request $request, Appointment $appointment): HttpResponse
    {
        $professional = $this->actor($request);
        abort_unless($professional->role === UserRole::Professional
            && $appointment->professional_id === $professional->id
            && $appointment->client_id !== null, 404);

        return $this->transferPatient($request, $professional, $appointment->client_id, to_route('agenda.showInternalAppointment', $appointment));
    }

    public function referPatient(Request $request, User $patient): HttpResponse
    {
        $professional = $this->actor($request);
        abort_unless($professional->role === UserRole::Professional, 403);

        return $this->transferPatient($request, $professional, $patient->id, to_route('clinicalRecords.index'));
    }

    private function transferPatient(Request $request, User $professional, int $patientId, RedirectResponse $redirect): HttpResponse
    {
        $patientQuery = User::query()->whereKey($patientId)->where('role', UserRole::Applicant->value)
            ->where('assigned_professional_id', $professional->id);
        abort_unless($patientQuery->exists(), 404);

        $data = $request->validate([
            'description' => ['required', 'string', 'max:4000'],
            'target_professional_id' => [
                'required',
                'integer',
                Rule::notIn([$professional->id]),
                Rule::exists('users', 'id')->where('role', UserRole::Professional->value),
            ],
        ], ['description.required' => 'Describe el motivo de la derivación.', 'target_professional_id.*' => 'Selecciona otro profesional para la derivación.']);

        $validateOnly = $request->boolean('validate_only');
        DB::transaction(function () use ($patientQuery, $professional, $data, $validateOnly): void {
            $client = $patientQuery->lockForUpdate()->firstOrFail();
            if ($validateOnly) {
                return;
            }

            $destination = User::query()->where('role', UserRole::Professional->value)
                ->findOrFail((int) $data['target_professional_id']);
            $client->forceFill(['assigned_professional_id' => $destination->id])->save();

            DB::table('patient_referrals')->insert([
                'patient_id' => $client->id,
                'source_professional_id' => $professional->id,
                'target_professional_id' => $destination->id,
                'description' => Crypt::encryptString($data['description']),
                'created_at' => now(),
            ]);

            $notice = new AppointmentActivity(AppointmentActivity::CLIENT_REFERRED, $client->id);
            PlatformNotices::assistants($notice);
            PlatformNotices::send($destination, $notice);
        }, 3);

        if ($validateOnly) {
            return response()->noContent();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paciente derivado. Las citas existentes conservan su profesional.']);

        return $redirect;
    }

    public function index(Request $request, AppointmentAvailability $availability): Response
    {
        $user = $this->actor($request);
        $customer = $user->role === UserRole::Applicant;
        $data = $request->validate([
            'intake_request_id' => [$user->role === UserRole::Assistant ? 'nullable' : 'exclude', 'integer', 'exists:intake_requests,id'],
            'client_id' => [
                $customer ? 'exclude' : 'nullable',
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
        if ($requesting && $date->lt($now->startOfDay())) {
            $date = $now->startOfDay();
        }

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
                    ->when(isset($data['date']), fn ($query) => $query
                        ->where('starts_at', '>=', $date->utc())
                        ->where('starts_at', '<', $date->addDay()->utc())))
            ->orderByDesc('starts_at')->orderByDesc('id')->get();

        return Inertia::render('Appointments', [
            'mode' => $user->role->value,
            'listFilters' => [
                'date' => ! $customer && isset($data['date']) ? $date->toDateString() : null,
                'professionalId' => $user->role === UserRole::Assistant ? $professional?->id : null,
            ],
            'date' => $date->toDateString(),
            'today' => $now->toDateString(),
            'availableDays' => fn () => (object) (($customer || $requesting) && $professional !== null
                ? $availability->monthDays($professional, $date, publicBooking: $customer, notBefore: $customer ? null : $now)
                : []),
            'professionalId' => $professional?->id,
            'initialInterviewPrice' => ! $customer && $requesting ? $this->interviewPrice() : null,
            'intake' => $intake === null ? null : [
                'id' => $intake->id,
                'name' => $intake->name,
                'price' => $this->interviewPrice(),
            ],
            'clientId' => isset($data['client_id']) ? (int) $data['client_id'] : null,
            'assignedProfessional' => $customer ? $professional?->name : null,
            'professionals' => $user->role === UserRole::Assistant ? $this->accounts(UserRole::Professional) : [],
            'carePackages' => fn () => ! $requesting || $intake !== null ? [] : CarePackage::query()->withinValidity()
                ->whereHas('clinicalRecord', fn ($query) => $query->whereNotNull('patient_id')
                    ->when($customer, fn ($records) => $records->where('patient_id', $user->id))
                    ->when($user->role === UserRole::Professional, fn ($records) => $records->whereIn('patient_id', User::query()
                        ->where('assigned_professional_id', $user->id)->select('id'))))
                ->with('clinicalRecord:id,patient_id')->withCount('coveredAppointments')->latest('id')->get()
                ->map(fn (CarePackage $package) => [
                    'id' => $package->id,
                    'patientId' => $package->clinicalRecord?->patient_id,
                    'remaining' => $package->session_count - $package->covered_appointments_count,
                    'discountConfirmed' => $package->discount_confirmed,
                ])->filter(fn (array $package) => $package['remaining'] > 0)->values(),
            'clients' => $customer ? [] : $this->accounts(UserRole::Applicant),
            'slots' => ($customer || $requesting) && $professional !== null ? array_map(fn (array $slot): array => [
                'start' => $slot['start']->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
                'end' => $slot['end']->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            ], $availability->slots($professional, $date, publicBooking: $customer, notBefore: $customer ? null : $now)) : [],
            'appointments' => array_map(
                fn (array $entry, Appointment $appointment): array => [
                    ...$entry,
                    ...$this->changeActions($appointment, $user->role),
                ],
                $this->present(array_values($appointments->all()), $customer, $user->role === UserRole::Assistant),
                array_values($appointments->all()),
            ),
            'requesting' => $requesting,
        ]);
    }

    public function show(Request $request, Appointment $appointment, ClinicalRecordController $clinical): HttpResponse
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
        $transferRecord = $appointment->transfer()->first();
        $paypalRecord = $appointment->paypalPayment()->first();
        $transfer = $assistant || $customer ? $transferRecord : null;
        $paypal = $assistant || $customer ? $paypalRecord : null;
        $paypalAmount = $paypal->amount ?? PayPalApi::amount($appointment->session_price_usd ?? config('appointments.session_price_usd'));
        $creator = User::query()->find($appointment->created_by);
        $submitter = $transferRecord?->submitted_by === null ? null : User::query()->find($transferRecord->submitted_by);
        $verifier = $appointment->payment_verified_by === null ? null : User::query()->find($appointment->payment_verified_by);
        $paypalCaptured = $paypalRecord?->status === AppointmentPayPalPayment::COMPLETED;
        $paypalApplied = $paypalRecord?->applied_at !== null;
        $source = $request->query('from');
        $fromPayments = $assistant && $source === 'payments';
        $fromIntakeDetails = $assistant && $source === 'intake-details' && $appointment->intake_request_id !== null;
        $fromIntakeList = $assistant && $source === 'intake-list' && $appointment->intake_request_id !== null;
        $fromCalendar = $user->role === UserRole::Professional && $source === 'calendar';
        $canAccessInterviewNote = $user->role === UserRole::Professional && $appointment->intake_request_id !== null;
        $intake = $canAccessInterviewNote || $assistant ? $appointment->intakeRequest()->first() : null;
        $canConclude = $canAccessInterviewNote && $this->canConcludeInterview($appointment);
        $canRefer = $user->role === UserRole::Professional
            && User::query()->whereKey($appointment->client_id)
                ->where('assigned_professional_id', $user->id)->exists();
        $appointmentDetails = $this->present([$appointment], $customer, $assistant)[0];
        [$backLabel, $backUrl] = match (true) {
            $source === 'dashboard' => ['Panel', route('dashboard')],
            $fromIntakeDetails => ['Detalle de solicitud', route('intake.show', $appointment->intake_request_id)],
            $fromIntakeList => ['Solicitudes', route('intake.index')],
            $fromCalendar => ['Agenda', route('agenda.calendar', ['date' => substr($appointmentDetails['starts_at'], 0, 10)])],
            $assistant && $source === 'patient-profile' && $appointment->client_id !== null => ['Detalle del paciente', route('staff.showClient', $appointment->client_id)],
            $user->role === UserRole::Professional && $source === 'patient-profile' && $appointment->client_id !== null
                && User::query()->whereKey($appointment->client_id)->where('assigned_professional_id', $user->id)->exists() => ['Ficha clínica', route('clinicalRecords.show', $appointment->client_id)],
            $assistant && $source === 'patient-billing' && $appointment->client_id !== null => ['Pagos y saldos', route('patientBilling.forPatient', $appointment->client_id)],
            $customer && $source === 'patient-billing' => ['Pagos y saldos', route('patientBilling.own')],
            $fromPayments => ['Pagos', route('agenda.payments')],
            $customer => ['Mis citas', route('agenda.appointments')],
            default => ['Citas', route('agenda.internalAppointments')],
        };

        Inertia::encryptHistory();

        $response = Inertia::render('AppointmentDetails', [
            'appointment' => [
                ...$appointmentDetails,
                'reason' => $intake->reason ?? $appointment->reason,
                'intake_contact' => $intake === null ? null : [
                    'email' => $intake->email,
                    'whatsapp' => $intake->whatsapp,
                ],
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
            'reschedulingHistory' => fn () => $this->changeHistory($appointment, 'reschedule'),
            'cancellationHistory' => fn () => $this->changeHistory($appointment, 'cancel'),
            'createdAt' => $this->displayDate($appointment->created_at->toDateTimeString()),
            'creationSource' => $appointment->intake_request_id !== null ? 'intake' : $creator?->role->value,
            'creationActor' => $creator?->role->value,
            'creationActorName' => $creator?->name,
            'paymentRegistration' => $transferRecord !== null || $paypalCaptured ? [
                'date' => $this->displayDate(($transferRecord->created_at ?? $paypalRecord->updated_at)->toDateTimeString()),
                'method' => $transferRecord !== null ? 'transfer' : 'paypal',
                'actor' => $transferRecord === null ? UserRole::Applicant->value : $submitter?->role->value,
            ] : null,
            'paymentConfirmation' => $appointment->payment_verified_at === null ? null : [
                'date' => $this->displayDate($appointment->payment_verified_at),
                'method' => $paypalApplied ? 'paypal' : ($transferRecord !== null ? 'transfer' : null),
                'actor' => $verifier?->role->value,
            ],
            'canReferClient' => $canRefer,
            'mode' => $user->role->value,
            'clinical' => fn () => $clinical->appointmentForms($user, $appointment),
            'nextSessionClientId' => $user->role === UserRole::Professional
                && $appointment->status === Appointment::CONFIRMED
                && $appointment->client_id !== null
                && User::query()->whereKey($appointment->client_id)->where(function (Builder $query) use ($appointment, $user): void {
                    $query->where('assigned_professional_id', $user->id)
                        ->when($appointment->intake_request_id !== null, fn (Builder $query) => $query->orWhereNull('assigned_professional_id'));
                })->exists() ? $appointment->client_id : null,
            'backUrl' => $backUrl,
            'paypal' => [
                'enabled' => $customer && $transfer === null && $paypalAmount !== null && PayPalApi::configured(),
                'returning' => $customer && $request->boolean('paypal_return') && $paypal?->order_id !== null,
                'amount' => $paypalAmount,
                'status' => $paypal?->status,
                'applied' => $paypal?->applied_at !== null,
            ],
            'interviewConclusion' => ($canAccessInterviewNote || $assistant) && $appointment->interview_outcome !== null ? [
                'outcome' => $appointment->interview_outcome->value,
                'concluded_at' => $appointment->interview_concluded_at === null ? null : $this->displayDate($appointment->interview_concluded_at),
                'referral' => $appointment->interview_referral_id === null ? null
                    : User::query()->whereKey($appointment->interview_referral_id)->value('name'),
                ...($canAccessInterviewNote ? ['note' => $appointment->interview_note] : []),
            ] : null,
            'canCreatePatient' => $canAccessInterviewNote && $intake !== null && $intake->discarded_at === null
                && $appointment->client_id === null && $appointment->status === Appointment::CONFIRMED
                && in_array($appointment->interview_outcome, [InterviewOutcome::ContinueCare, InterviewOutcome::Refer], true),
            'canConcludeInterview' => $canConclude,
            'canRecordAttendance' => AppointmentAttendanceController::canRecord($user, $appointment),
            'hasSessionEvolution' => $user->role === UserRole::Professional && AppointmentAttendanceController::hasEvolution($appointment),
            'referralOptions' => $canRefer || $canConclude
                ? array_values(array_filter($this->accounts(UserRole::Professional), fn (array $account): bool => $account['id'] !== $user->id)) : [],
            ...$this->changeActions($appointment, $user->role),
            'openPaymentForm' => ($customer || $assistant)
                && $transfer === null && $request->boolean('register_payment'),
            'backLabel' => $backLabel,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function store(Request $request, AppointmentAvailability $availability, AppointmentTransfers $transfers): HttpResponse
    {
        $user = $this->actor($request);
        $validateOnly = $user->role === UserRole::Professional && $request->boolean('validate_only');
        $customer = $user->role === UserRole::Applicant;
        $confirmPayment = $request->boolean('confirm_payment');
        abort_if($confirmPayment && $user->role !== UserRole::Assistant, 403);
        $fromIntake = $user->role === UserRole::Assistant && $request->filled('intake_request_id');
        $directIntake = ! $customer && ! $fromIntake && $request->boolean('first_contact');
        $interview = $fromIntake || $directIntake;
        $data = $request->validate([
            'first_contact' => [$customer ? 'exclude' : 'sometimes', 'boolean'],
            'intake_request_id' => [$fromIntake ? 'required' : 'exclude', 'integer'],
            ...($directIntake ? [
                'contact' => ['required', 'array:name,email,whatsapp,accepts_data_use'],
                'contact.name' => IntakeRequest::contactRules()['name'],
                'contact.email' => IntakeRequest::contactRules()['email'],
                'contact.whatsapp' => IntakeRequest::contactRules()['whatsapp'],
                'contact.accepts_data_use' => ['accepted'],
            ] : ['contact' => ['exclude']]),
            'professional_id' => [$customer || $user->role === UserRole::Professional ? 'exclude' : 'required', 'integer'],
            'client_id' => [$customer || $interview ? 'exclude' : 'required', 'integer'],
            'care_package_id' => [$interview ? 'exclude' : 'nullable', 'integer'],
            'confirm_payment' => ['sometimes', 'boolean'],
            'reason' => [$fromIntake ? 'exclude' : 'required', 'string', 'max:1000'],
            'starts_at' => ['required', 'date_format:'.AppointmentAvailability::LOCAL_FORMAT],
        ], [
            'professional_id.*' => 'Selecciona un profesional.',
            'client_id.*' => 'Selecciona un cliente.',
            'reason.required' => 'Escribe el motivo de consulta.',
            'contact.name.*' => 'Ingresa el nombre completo.',
            'contact.email.*' => 'Ingresa un correo electrónico válido.',
            'contact.whatsapp.*' => 'Ingresa un número de WhatsApp válido.',
            'contact.accepts_data_use.accepted' => 'Confirma que la persona autorizó el uso de sus datos.',
            'reason.*' => 'El motivo debe tener hasta 1000 caracteres.',
            'starts_at.*' => 'Selecciona una fecha y hora de inicio válidas.',
        ]);

        $interviewPrice = $interview ? $this->interviewPrice() : null;
        if ($interview && $interviewPrice === null) {
            throw ValidationException::withMessages(['intake_request_id' => 'La tarifa de la entrevista no está disponible.']);
        }

        $confirmPayment = $confirmPayment && $interviewPrice !== '0.00';
        $packageId = isset($data['care_package_id']) ? (int) $data['care_package_id'] : null;
        if ($packageId !== null && $confirmPayment) {
            throw ValidationException::withMessages(['care_package_id' => 'La sesión cubierta se paga mediante los abonos del paquete.']);
        }
        $sessionPrice = $interview || $packageId !== null ? null : PayPalApi::amount(config('appointments.session_price_usd'));
        if ($user->role === UserRole::Professional && ! $interview && $packageId === null && $sessionPrice === null) {
            throw ValidationException::withMessages(['starts_at' => 'Configura la tarifa individual antes de registrar la cita.']);
        }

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
        $intakeId = $fromIntake ? (int) $data['intake_request_id'] : null;
        $localStart = CarbonImmutable::parse($data['starts_at'], AppointmentAvailability::TIMEZONE);
        $start = $localStart->utc();

        $create = function (?string $receiptPath) use ($data, $customer, $professionalId, $clientId, $localStart, $start, $user, $availability, $transfer, $intakeId, $interviewPrice, $validateOnly, $packageId, $sessionPrice, $directIntake): ?Appointment {
            $intake = $intakeId === null ? null : IntakeRequest::query()->whereKey($intakeId)->lockForUpdate()->firstOrFail();
            if ($intake?->discarded_at !== null) {
                throw ValidationException::withMessages(['intake_request_id' => 'La solicitud fue descartada.']);
            }
            if ($intake !== null && $intake->activeInterview()->exists()) {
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

            if ($packageId !== null) {
                $package = CarePackage::query()->withinValidity()->whereKey($packageId)->whereHas('clinicalRecord',
                    fn ($query) => $query->where('patient_id', $clientId))->lockForUpdate()->first();
                if ($package === null || $package->coveredAppointments()->count() >= $package->session_count) {
                    throw ValidationException::withMessages(['care_package_id' => 'El paquete no pertenece al paciente o ya no tiene sesiones disponibles.']);
                }
            }

            $end = null;
            foreach ($availability->slots($professional, $localStart->startOfDay(), publicBooking: $customer, notBefore: $customer ? null : CarbonImmutable::now('UTC')) as $slot) {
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

            if ($validateOnly) {
                return null;
            }

            if ($directIntake) {
                $contact = $data['contact'];
                $intake = IntakeRequest::query()->create([
                    'name' => $contact['name'],
                    'email' => $contact['email'],
                    'whatsapp' => IntakeRequest::normalizeWhatsApp($contact['whatsapp']),
                    'reason' => $data['reason'],
                    'data_use_accepted_at' => now(),
                    'data_use_notice_version' => IntakeRequest::DATA_USE_NOTICE_VERSION,
                ]);
            }

            $appointment = Appointment::query()->make([
                'professional_id' => $professionalId,
                'client_id' => $clientId,
                'created_by' => $user->id,
                'starts_at' => $start,
                'reason' => $intake === null ? $data['reason'] : 'Entrevista inicial',
                'intake_request_id' => $intake?->id,
                'interview_price_usd' => $interviewPrice,
                'care_package_id' => $packageId,
                'session_price_usd' => $sessionPrice,
                'ends_at' => $end,
                'status' => match (true) {
                    $interviewPrice === '0.00' || $packageId !== null => Appointment::CONFIRMED,
                    $customer || $intake !== null => Appointment::HELD,
                    $user->role === UserRole::Professional => Appointment::PAYMENT_PENDING,
                    default => Appointment::CONFIRMED,
                },
                'held_until' => $packageId === null && ($customer || $intake !== null) && $transfer === null && $interviewPrice !== '0.00'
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

            return $appointment;
        };

        $appointment = null;
        if ($transfer !== null) {
            $transfers->save($request, function (?string $receiptPath) use ($create, &$appointment): void {
                $appointment = $create($receiptPath);
            });
        } else {
            $appointment = DB::transaction(fn () => $create(null), 3);
        }

        if ($validateOnly) {
            return response()->noContent();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => match (true) {
                $confirmPayment => 'Cita y pago confirmados.',
                $interviewPrice === '0.00' => 'Entrevista inicial confirmada.',
                $interview => 'Entrevista apartada. Queda pendiente de pago durante 12 horas.',
                $packageId !== null => 'Cita agendada con una sesión del paquete.',
                $customer => 'Sesión apartada. Queda pendiente de pago.',
                $user->role === UserRole::Professional => 'Cita agendada y pendiente de pago.',
                default => 'Cita agendada. El cargo se registra cuando se confirme que la sesión se realizó.',
            },
        ]);

        if ($directIntake && $appointment !== null) {
            return $user->role === UserRole::Assistant
                ? to_route('intake.show', $appointment->intake_request_id)
                : to_route('agenda.showInternalAppointment', $appointment);
        }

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

    public function concludeInterview(Request $request, Appointment $appointment): HttpResponse
    {
        $professional = $this->actor($request);
        abort_unless($professional->role === UserRole::Professional
            && $appointment->professional_id === $professional->id
            && $appointment->intake_request_id !== null, 404);

        $data = $request->validate([
            'outcome' => ['required', Rule::enum(InterviewOutcome::class)],
            'note' => ['nullable', 'string', 'max:4000'],
            'referral_id' => [
                'exclude_unless:outcome,'.InterviewOutcome::Refer->value,
                'required',
                'integer',
                Rule::notIn([$professional->id]),
                Rule::exists('users', 'id')->where('role', UserRole::Professional->value),
            ],
        ], [
            'outcome.*' => 'Selecciona el resultado de la entrevista.',
            'note.*' => 'La nota clínica admite hasta 4000 caracteres.',
            'referral_id.*' => 'Selecciona otro profesional para la derivación.',
        ]);

        $validateOnly = $request->boolean('validate_only');
        DB::transaction(function () use ($appointment, $data, $validateOnly): void {
            IntakeRequest::query()->whereKey($appointment->intake_request_id)->lockForUpdate()->firstOrFail();
            $interview = Appointment::query()->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if (! $this->canConcludeInterview($interview)) {
                throw ValidationException::withMessages(['outcome' => 'La entrevista debe estar confirmada, haber terminado y no tener una conclusión registrada.']);
            }

            if ($validateOnly) {
                return;
            }

            $interview->forceFill([
                'interview_outcome' => InterviewOutcome::from($data['outcome']),
                'interview_note' => $data['note'] ?? null,
                'interview_concluded_at' => now(),
                'interview_referral_id' => $data['referral_id'] ?? null,
            ])->save();

            if ($interview->interview_outcome === InterviewOutcome::Refer) {
                PlatformNotices::assistants(new IntakeReferred($interview->intake_request_id));
            } elseif ($interview->interview_outcome === InterviewOutcome::ContinueCare && $interview->client_id === null) {
                PlatformNotices::assistants(new IntakeContinuing($interview->intake_request_id));
            }
        }, 3);

        if ($validateOnly) {
            return response()->noContent();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Conclusión de la entrevista registrada.']);

        return to_route('agenda.showInternalAppointment', $appointment);
    }

    private function canConcludeInterview(Appointment $appointment): bool
    {
        return $appointment->status === Appointment::CONFIRMED
            && $appointment->interview_outcome === null
            && CarbonImmutable::parse($appointment->starts_at, 'UTC')->lte(now());
    }

    public function verifyPayment(Request $request, Appointment $appointment): RedirectResponse
    {
        $assistant = $this->actor($request);
        DB::transaction(function () use ($appointment, $assistant): void {
            User::query()->whereKey($appointment->professional_id)->lockForUpdate()->firstOrFail();
            $pending = Appointment::query()->whereKey($appointment->id)->awaitingPayment()->lockForUpdate()->first();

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

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pago confirmado.']);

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
     * @return list<array{id: int, name: string, starts_at: string, ends_at: string, held_until: string|null, status: string, has_transfer: bool, has_receipt: bool, receipt_is_pdf: bool, paypal_in_progress: bool, has_outstanding_balance: bool, can_pay_session: bool, attendance: ?string, professional_name: string|null, is_initial_interview: bool}>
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
            'has_outstanding_balance' => $appointment->hasOutstandingSessionBalance(),
            'can_pay_session' => $appointment->hasUnpaidSessionRate(),
            'attendance' => $appointment->attendance,
            'professional_name' => $professionals->get($appointment->professional_id),
            'name' => $customer || $appointment->intake_request_id === null
                ? $accounts->get($customer ? $appointment->professional_id : $appointment->client_id, '')
                : $intakeNames->get($appointment->intake_request_id, ''),
            'starts_at' => $this->displayDate($appointment->starts_at),
            'ends_at' => $this->displayDate($appointment->ends_at),
            'held_until' => $appointment->paymentDeadline()?->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            'status' => $appointment->paymentDeadline()?->lte(now()) === true
                ? 'expired' : $appointment->status,
        ], $appointments);
    }

    /** @return array{canChangeAppointment: bool, canCancelAppointment: bool, outsideChangeWindow: bool, paymentStatusForChange: string} */
    private function changeActions(Appointment $appointment, UserRole $role): array
    {
        $start = CarbonImmutable::parse($appointment->starts_at, 'UTC');
        $scheduledFuture = in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true) && $start->gt(now());

        return [
            'canCancelAppointment' => $scheduledFuture,
            'paymentStatusForChange' => match (true) {
                $appointment->payment_verified_at !== null => 'verified',
                $appointment->interview_price_usd !== null && $appointment->interview_price_usd == 0 => 'waived',
                default => 'unverified',
            },
            'canChangeAppointment' => $appointment->attendance !== null ? false : ($role === UserRole::Assistant
                ? $appointment->hasActivePaymentWindow() || (in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true) && $appointment->interview_outcome === null)
                : $scheduledFuture),
            'outsideChangeWindow' => $start->lt(now()->addHours(AppointmentChangeController::CHANGE_NOTICE_HOURS)),
        ];
    }

    /** @return list<array{id: int, actor: ?string, role: ?string, reason: ?string, changedAt: string, previousStart: string, previousEnd: string, newStart: ?string, newEnd: ?string}> */
    private function changeHistory(Appointment $appointment, string $action): array
    {
        return array_values(DB::table('appointment_changes as changes')
            ->leftJoin('users as actors', 'actors.id', '=', 'changes.actor_id')
            ->where('changes.appointment_id', $appointment->id)
            ->where('changes.action', $action)
            ->orderByDesc('changes.created_at')->orderByDesc('changes.id')
            ->get(['changes.*', 'actors.name as current_actor_name', 'actors.role as current_actor_role'])
            ->map(fn ($change): array => [
                'id' => (int) $change->id,
                'actor' => $change->actor_name ?? $change->current_actor_name,
                'role' => $change->actor_role ?? $change->current_actor_role,
                'reason' => $change->reason === null ? null : Crypt::decryptString($change->reason),
                'changedAt' => $this->displayDate($change->created_at),
                'previousStart' => $this->displayDate($change->previous_start),
                'previousEnd' => $this->displayDate($change->previous_end),
                'newStart' => $change->new_start === null ? null : $this->displayDate($change->new_start),
                'newEnd' => $change->new_end === null ? null : $this->displayDate($change->new_end),
            ])->all());
    }

    private function displayDate(string $date): string
    {
        return CarbonImmutable::parse($date, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT);
    }
}
