<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\CarePackage;
use App\Models\ClinicalNote;
use App\Models\ClinicalRecord;
use App\Models\TherapeuticActivity;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\PatientIdentification;
use App\Services\PatientNextAppointment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ClinicalRecordController extends Controller
{
    private const array SECTION_TITLES = [
        'identification' => 'Identificación',
        'history' => 'Motivo e historia de consulta',
        'examination' => 'Examen del estado físico y mental',
        'treatment' => 'Plan de atención',
    ];

    private const array SECTIONS = [
        'identification' => [
            'evaluation_date' => 'Fecha de evaluación psicológica',
        ],
        'history' => [
            'reason' => 'Motivo de consulta profesional',
            'current_problem' => 'Problema actual',
            'problem_progress' => 'Evolución del problema',
            'personal_history' => 'Anamnesis personal',
            'family_history' => 'Anamnesis familiar',
            'psychometric_instruments' => 'Instrumentos psicométricos',
            'complementary_exams' => 'Exámenes complementarios',
        ],
        'examination' => [
            'appearance_behavior' => 'Aspecto, actitud y conducta',
            'consciousness' => 'Conciencia',
            'orientation' => 'Orientación',
            'memory' => 'Memoria',
            'attention' => 'Atención',
            'language' => 'Lenguaje',
            'thinking' => 'Pensamiento',
            'mood' => 'Afectividad y estado de ánimo',
            'perception' => 'Sensopercepción',
            'will' => 'Voluntad',
            'physiological_habits' => 'Hábitos fisiológicos',
            'physical_activity' => 'Actividad física',
            'device_use' => 'Uso de dispositivos',
        ],
        'treatment' => [
            'diagnosis' => 'Diagnóstico o criterio transdiagnóstico',
            'prognosis' => 'Pronóstico',
            'treatment_plan' => 'Plan de tratamiento',
            'recommendations' => 'Recomendaciones',
        ],
    ];

    public function index(Request $request): Response
    {
        $actor = $this->actor($request);

        $lastSession = Appointment::query()->select('starts_at')
            ->whereColumn('client_id', 'users.id')
            ->whereIn('status', Appointment::SCHEDULED_STATUSES)
            ->where('ends_at', '<=', now('UTC'))
            ->latest('starts_at')->limit(1);
        $patients = $this->patients($actor)->select(['id', 'name'])
            ->addSelect(['last_session' => $lastSession])->orderBy('name')->get();

        return $this->privatePage($request, 'ClinicalRecords', [
            'patients' => $patients->map(fn (User $patient): array => [
                'id' => $patient->id,
                'name' => $patient->name,
                'lastSession' => $patient->getAttribute('last_session') === null
                    ? null
                    : CarbonImmutable::parse($patient->getAttribute('last_session'), 'UTC')
                        ->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            ]),
        ]);
    }

    public function show(Request $request, User $patient): Response
    {
        $actor = $this->actor($request);
        $this->patients($actor)->whereKey($patient->id)->firstOrFail();
        $record = ClinicalRecord::query()->where('patient_id', $patient->id)->first();
        $sessions = $this->sessions($actor, $patient)->latest('starts_at')->get(['id', 'starts_at', 'intake_request_id', 'attendance']);
        $notes = $record?->notes()->latest('session_date')->latest('id')->get() ?? collect();
        $notedAppointments = $notes->pluck('appointment_id')->filter()->flip();
        $latestSession = $sessions->first(fn (Appointment $entry): bool => $entry->attendance !== Appointment::NOT_ATTENDED);
        $intakes = Appointment::query()
            ->where('client_id', $patient->id)
            ->whereNotNull('intake_request_id')->whereNotNull('interview_outcome')
            ->latest('interview_concluded_at')->get(['id', 'starts_at', 'professional_id', 'interview_outcome', 'interview_concluded_at', 'interview_note']);

        $intakeReason = $this->intakeReason($patient);

        return $this->privatePage($request, 'ClinicalRecordDetails', [
            'carePackages' => $record?->carePackages()->withCount('completedAppointments')->withSum('confirmedPayments as paid_cents', 'amount_cents')->latest('id')->get()->map(fn (CarePackage $package): array => [
                'id' => $package->id,
                'sessions' => $package->session_count,
                'completedSessions' => $package->completed_appointments_count,
                'price' => number_format($package->price_cents / 100, 2, '.', ''),
                'expiresOn' => $package->expires_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                'expired' => $package->hasExpired(),
                'paid' => $package->isPaidInFull(),
                'usedSessions' => $package->hasExpired() ? $package->session_count : $package->completed_appointments_count,
                'assignedOn' => $package->created_at->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
            ]) ?? [],
            'assignedActivityCount' => TherapeuticActivity::query()->where('patient_id', $patient->id)->count(),
            'upcomingAppointments' => PatientNextAppointment::upcoming($patient->id, $actor->id),
            'patient' => ['id' => $patient->id, 'name' => $patient->name],
            'fields' => $record->fields ?? (object) [],
            'sections' => $this->sections(),
            'intakeReason' => $intakeReason,
            'referralOptions' => User::query()->where('role', UserRole::Professional->value)
                ->whereKeyNot($actor->id)->orderBy('name')->get(['id', 'name']),
            'identification' => [
                ...array_map(fn (string $label, string $key): array => [
                    'label' => $label, 'value' => PatientIdentification::values($patient)[$key] ?? null,
                ], PatientIdentification::FIELDS, array_keys(PatientIdentification::FIELDS)),
                ['label' => 'Edad', 'value' => isset($patient->patient_identification['birth_date'])
                    ? (string) CarbonImmutable::parse($patient->patient_identification['birth_date'], AppointmentAvailability::TIMEZONE)->age : null],
            ],
            'latestSession' => $latestSession === null ? null : $this->localStart($latestSession),
            'notes' => $notes->map(fn (ClinicalNote $note): array => [
                'id' => $note->id,
                'author' => $note->author_name,
                'date' => $note->session_date,
                'content' => $note->content,
                'appointmentId' => $note->appointment_id,
            ]),
            'interviews' => $intakes->map(fn (Appointment $entry): array => [
                'id' => $entry->id,
                'date' => $entry->interview_concluded_at === null ? $this->localStart($entry)
                    : $this->localStart($entry, $entry->interview_concluded_at),
                'outcome' => $entry->interview_outcome?->value,
                'content' => $entry->professional_id === $actor->id ? $entry->interview_note : null,
                'canOpenAppointment' => $entry->professional_id === $actor->id,
            ]),
            'sessions' => $sessions->filter(fn (Appointment $entry): bool => $entry->intake_request_id === null
                && $entry->attendance !== Appointment::NOT_ATTENDED && ! $notedAppointments->has($entry->id))->values()->map(fn (Appointment $entry): array => [
                    'id' => $entry->id, 'date' => $this->localStart($entry),
                ]),
        ]);
    }

    public function storeCarePackage(Request $request, User $patient): RedirectResponse
    {
        $actor = $this->actor($request);
        $this->patients($actor)->whereKey($patient->id)->firstOrFail();

        $data = $request->validate([
            'validity_months' => ['required', 'integer', 'between:1,1200'],
            'sessions' => ['required', 'integer', 'between:1,65535'],
            'price' => ['required', 'string', 'regex:/^[0-9]{1,7}(?:\.[0-9]{1,2})?$/D'],
        ], [
            'validity_months.*' => 'Indica una vigencia válida en meses.',
            'sessions.*' => 'Indica una cantidad válida de sesiones.',
            'price.*' => 'Ingresa un importe en USD con hasta dos decimales.',
        ]);

        DB::transaction(function () use ($actor, $patient, $data): void {
            $this->patients($actor)->whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $record = ClinicalRecord::query()->firstOrCreate(['patient_id' => $patient->id], ['fields' => []]);
            $hasActivePackage = $record->carePackages()->withinValidity()->withCount('completedAppointments')->get()
                ->contains(fn (CarePackage $package): bool => $package->completed_appointments_count < $package->session_count);
            if ($hasActivePackage) {
                throw ValidationException::withMessages(['sessions' => 'El paciente ya tiene un paquete en curso.']);
            }

            [$whole, $decimals] = array_pad(explode('.', $data['price'], 2), 2, '');
            $record->carePackages()->create([
                'assigned_by' => $actor->id,
                'expires_at' => CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->addMonthsNoOverflow((int) $data['validity_months'])->utc(),
                'session_count' => (int) $data['sessions'],
                'price_cents' => ((int) $whole * 100) + (int) str_pad($decimals, 2, '0'),
            ]);
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Paquete vinculado al plan de atención.']);

        return to_route('clinicalRecords.show', $patient);
    }

    public function extendCarePackage(Request $request, User $patient, CarePackage $carePackage): RedirectResponse
    {
        $actor = $this->actor($request);
        $this->patients($actor)->whereKey($patient->id)->firstOrFail();
        $data = $request->validate([
            'months' => ['required', 'integer', 'between:1,1200'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($patient, $actor, $carePackage, $data): void {
            $this->patients($actor)->whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $package = CarePackage::query()->whereHas('clinicalRecord', fn ($query) => $query->where('patient_id', $patient->id))
                ->whereNotNull('expires_at')->withinValidity()->lockForUpdate()->findOrFail($carePackage->id);
            abort_if($package->completedAppointments()->count() >= $package->session_count, 404);
            $previous = $package->expires_at;
            $expires = $previous?->setTimezone(AppointmentAvailability::TIMEZONE)->addMonthsNoOverflow((int) $data['months'])->utc();
            DB::table('care_package_extensions')->insert([
                'care_package_id' => $package->id,
                'actor_id' => $actor->id,
                'previous_expires_at' => $previous,
                'expires_at' => $expires,
                'reason' => Crypt::encryptString($data['reason']),
                'created_at' => now(),
            ]);
            $package->forceFill(['expires_at' => $expires, 'expiry_reminders' => []])->save();
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Vigencia del paquete extendida.']);

        return to_route('clinicalRecords.show', $patient);
    }

    public function update(Request $request, User $patient, string $section): RedirectResponse
    {
        $actor = $this->actor($request);
        $this->patients($actor)->whereKey($patient->id)->firstOrFail();

        return $this->saveSection($request, $section, function () use ($actor, $patient): ClinicalRecord {
            $this->patients($actor)->whereKey($patient->id)->lockForUpdate()->firstOrFail();

            return ClinicalRecord::query()->firstOrNew(['patient_id' => $patient->id]);
        }, to_route('clinicalRecords.show', $patient));
    }

    public function updateFromAppointment(Request $request, Appointment $appointment, string $section): RedirectResponse
    {
        abort_unless(in_array($section, ['history', 'treatment'], true), 404);
        $actor = $this->actor($request);
        $this->authorizeAppointment($actor, $appointment);

        return $this->saveSection($request, $section, function () use ($actor, $appointment): ClinicalRecord {
            return $this->lockAppointmentRecord($actor, $appointment);
        }, to_route('agenda.showInternalAppointment', $appointment));
    }

    private function saveSection(Request $request, string $section, callable $resolveRecord, RedirectResponse $redirect): RedirectResponse
    {
        $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString();
        abort_unless(isset(self::SECTIONS[$section]), 404);
        $keys = array_keys(self::SECTIONS[$section]);
        $rules = ['fields' => ['required', 'array:'.implode(',', $keys)]];
        foreach ($keys as $key) {
            $rules['fields.'.$key] = match ($key) {
                'reason' => ['required', 'string', 'max:5000'],
                'evaluation_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today],
                default => ['nullable', 'string', 'max:5000'],
            };
        }
        $data = $request->validate($rules, [
            'fields.reason.required' => 'Ingresa el motivo de consulta profesional.',
            'fields.evaluation_date.required' => 'Indica la fecha de evaluación.',
        ]);

        DB::transaction(function () use ($resolveRecord, $data): void {
            $record = $resolveRecord();
            $record->fields = array_replace($record->fields ?? [], $data['fields']);
            $record->save();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sección guardada.']);

        return $redirect;
    }

    public function storeNote(Request $request, User $patient): RedirectResponse
    {
        $actor = $this->actor($request);
        $this->patients($actor)->whereKey($patient->id)->firstOrFail();
        $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString();
        $data = $request->validate([
            'appointment_id' => ['nullable', 'integer'],
            'session_date' => ['required_without:appointment_id', 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.$today],
            'content' => ['required', 'string', 'max:12000'],
        ], [
            'content.required' => 'Escribe la nota de evolución.',
            'session_date.required_without' => 'Indica la fecha o vincula una cita.',
        ]);

        DB::transaction(function () use ($actor, $patient, $data): void {
            $this->patients($actor)->whereKey($patient->id)->lockForUpdate()->firstOrFail();
            $appointment = isset($data['appointment_id']) ? $this->sessions($actor, $patient)->find((int) $data['appointment_id']) : null;
            if ($appointment === null && isset($data['appointment_id'])) {
                throw ValidationException::withMessages(['appointment_id' => 'Selecciona una cita finalizada de este paciente.']);
            }
            if ($appointment !== null) {
                $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
                if (! AppointmentAttendanceController::canRecord($actor, $locked) || AppointmentAttendanceController::hasEvolution($locked)) {
                    throw ValidationException::withMessages(['appointment_id' => 'Esta cita ya tiene un cierre o una evolución registrada.']);
                }

                app(AppointmentAttendanceController::class)->recordOutcome($actor, $locked, Appointment::ATTENDED, $data['content']);

                return;
            }

            $record = ClinicalRecord::query()->firstOrCreate(['patient_id' => $patient->id], ['fields' => []]);
            $record->notes()->create([
                'author_id' => $actor->id,
                'author_name' => $actor->name,
                'session_date' => $data['session_date'],
                'content' => $data['content'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nota de evolución registrada.']);

        return $request->query('from') === 'patients'
            ? to_route('clinicalRecords.index')
            : to_route('clinicalRecords.show', $patient);
    }

    public function storeAppointmentNote(Request $request, Appointment $appointment, AppointmentAttendanceController $attendance): RedirectResponse
    {
        return $attendance->update($request, $appointment);
    }

    /** @return array<string, mixed>|null */
    public function appointmentForms(User $actor, Appointment $appointment): ?array
    {
        if (! $this->canUseAppointment($actor, $appointment)) {
            return null;
        }

        $record = ClinicalRecord::query()->where($this->recordKey($appointment))->first();
        $reason = $this->appointmentIntakeReason($appointment);

        return [
            'fields' => $record->fields ?? (object) [],
            'sections' => array_values(array_filter($this->sections(), fn (array $section): bool => in_array($section['id'], ['history', 'treatment'], true))),
            'intakeReason' => $reason,
        ];
    }

    private function lockAppointmentRecord(User $actor, Appointment $appointment): ClinicalRecord
    {
        $locked = Appointment::query()->lockForUpdate()->findOrFail($appointment->id);
        if ($locked->client_id !== null) {
            User::query()->whereKey($locked->client_id)->lockForUpdate()->firstOrFail();
        }
        $this->authorizeAppointment($actor, $locked);

        return ClinicalRecord::query()->firstOrNew($this->recordKey($locked));
    }

    /** @return array<string, int> */
    private function recordKey(Appointment $appointment): array
    {
        return $appointment->client_id === null
            ? ['interview_id' => $appointment->id]
            : ['patient_id' => $appointment->client_id];
    }

    private function authorizeAppointment(User $actor, Appointment $appointment): void
    {
        abort_unless($this->canUseAppointment($actor, $appointment), 404);
    }

    private function canUseAppointment(User $actor, Appointment $appointment): bool
    {
        if ($actor->role !== UserRole::Professional
            || $appointment->professional_id !== $actor->id
            || ! in_array($appointment->status, Appointment::SCHEDULED_STATUSES, true)
            || $appointment->attendance === Appointment::NOT_ATTENDED
            || $appointment->starts_at > now('UTC')->toDateTimeString()) {
            return false;
        }

        $interview = $appointment->intake_request_id !== null;
        if ($appointment->client_id === null) {
            return $interview;
        }

        $patient = User::query()->where('role', UserRole::Applicant->value)->find($appointment->client_id);

        return $patient !== null && ($patient->assigned_professional_id === $actor->id
            || ($interview && $patient->assigned_professional_id === null));
    }

    private function appointmentIntakeReason(Appointment $appointment): ?string
    {
        return $appointment->intakeRequest()->first()->reason
            ?? ($appointment->client_id === null ? null : $this->intakeReason($appointment->client_id));
    }

    private function intakeReason(User|int $patient): ?string
    {
        $interview = Appointment::query()
            ->where('client_id', $patient instanceof User ? $patient->id : $patient)
            ->whereNotNull('intake_request_id')->oldest('starts_at')->first();

        return $interview?->intakeRequest()->first()?->reason;
    }

    /** @return list<array{id: string, title: string, fields: array<string, string>}> */
    private function sections(): array
    {
        $sections = [];
        foreach (self::SECTIONS as $id => $fields) {
            $sections[] = ['id' => $id, 'title' => self::SECTION_TITLES[$id], 'fields' => $fields];
        }

        return $sections;
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === UserRole::Professional, 403);

        return $user;
    }

    /** @return Builder<User> */
    private function patients(User $actor): Builder
    {
        return User::query()->where('role', UserRole::Applicant->value)->where('assigned_professional_id', $actor->id);
    }

    /** @return Builder<Appointment> */
    private function sessions(User $actor, User $patient): Builder
    {
        return Appointment::query()->where('client_id', $patient->id)->where('professional_id', $actor->id)
            ->whereIn('status', Appointment::SCHEDULED_STATUSES)->where('ends_at', '<=', now());
    }

    private function localStart(Appointment $entry, ?string $timestamp = null): string
    {
        return CarbonImmutable::parse($timestamp ?? $entry->starts_at, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE)
            ->format(AppointmentAvailability::LOCAL_FORMAT);
    }

    /** @param array<string, mixed> $props */
    private function privatePage(Request $request, string $page, array $props): Response
    {
        Inertia::encryptHistory();
        $response = Inertia::render($page, $props)->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
