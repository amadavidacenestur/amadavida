<?php

namespace App\Http\Controllers;

use App\Enums\InterviewOutcome;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\ClinicalRecord;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\FirstContactReceived;
use App\Services\PlatformNotices;
use App\Services\StaffAccounts;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class IntakeRequestController extends Controller
{
    private const string TURNSTILE_ACTION = 'first_contact';

    private const string DATA_USE_NOTICE_VERSION = '1';

    private const string DATA_USE_NOTICE = 'Amada Vida usará tu nombre, correo, WhatsApp y motivo de consulta para responder a tu solicitud, orientarte y coordinar una entrevista inicial. La asistente de Amada Vida podrá consultar tu solicitud para ayudarte con estos pasos.';

    public function create(Request $request): Response
    {
        return Inertia::render('FirstContact', [
            'received' => $request->session()->get('intake_received', false),
            'dataUseNotice' => self::DATA_USE_NOTICE,
            'dataUseNoticeVersion' => self::DATA_USE_NOTICE_VERSION,
            'turnstileEnabled' => config('services.turnstile.enabled') === true,
            'turnstileSiteKey' => config('services.turnstile.enabled') === true ? config('services.turnstile.site_key') : null,
            'turnstileAction' => self::TURNSTILE_ACTION,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $details = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9](?:[ ()-]*[0-9]){6,14}$/D'],
            'reason' => ['required', 'string', 'max:1000'],
            'accepts_data_use' => ['accepted'],
            'data_use_notice_version' => ['required', Rule::in([self::DATA_USE_NOTICE_VERSION])],
        ], [
            'name.*' => 'Ingresa tu nombre completo (hasta 255 caracteres).',
            'email.*' => 'Ingresa un correo electrónico válido.',
            'whatsapp.*' => 'Ingresa tu número de WhatsApp con código de país y entre 7 y 15 dígitos.',
            'data_use_notice_version.*' => 'Actualiza la página para revisar el aviso vigente.',
            'accepts_data_use.accepted' => 'Confirma el uso de tus datos para enviar la solicitud.',
            'reason.required' => 'Cuéntanos brevemente el motivo de tu consulta.',
            'reason.*' => 'Escribe un motivo de hasta 1000 caracteres.',
        ]);

        if (config('services.turnstile.enabled') === true) {
            $token = $request->validate([
                'turnstile_token' => ['required', 'string', 'max:2048'],
            ], ['turnstile_token.*' => 'Completa la verificación de seguridad para enviar la solicitud.']);
            $this->verifyTurnstile($token['turnstile_token']);
        }

        $phone = preg_replace('/[^0-9+]/', '', $details['whatsapp']);
        $details['whatsapp'] = preg_match('/^09[0-9]{8}$/D', $phone) === 1 ? '+593'.substr($phone, 1) : $phone;
        DB::transaction(function () use ($details): void {
            $intake = IntakeRequest::query()->create([
                'name' => $details['name'],
                'email' => $details['email'],
                'whatsapp' => $details['whatsapp'],
                'reason' => $details['reason'],
                'data_use_accepted_at' => now(),
                'data_use_notice_version' => self::DATA_USE_NOTICE_VERSION,
            ]);

            PlatformNotices::assistants(new FirstContactReceived($intake->id));
        });

        return to_route('intake.create')->with('intake_received', true);
    }

    private function verifyTurnstile(string $token): void
    {
        $secret = config('services.turnstile.secret_key');
        $hostname = parse_url(config('app.url'), PHP_URL_HOST);
        $unavailable = 'La verificación de seguridad está temporalmente indisponible. Intenta de nuevo.';

        if (! is_string($secret) || $secret === '' || ! is_string($hostname) || $hostname === '') {
            throw ValidationException::withMessages(['turnstile_token' => $unavailable]);
        }

        try {
            $response = Http::asForm()->acceptJson()->connectTimeout(3)->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $token,
                ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['turnstile_token' => $unavailable]);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages(['turnstile_token' => $unavailable]);
        }

        if ($response->json('success') !== true || $response->json('action') !== self::TURNSTILE_ACTION
            || $response->json('hostname') !== $hostname) {
            throw ValidationException::withMessages(['turnstile_token' => 'No pudimos verificar el envío. Intenta de nuevo.']);
        }
    }

    public function index(Request $request): HttpResponse
    {
        $requests = IntakeRequest::query()->with('activeInterview.transfer')
            ->whereDoesntHave('interviews', fn ($query) => $query->whereNotNull('client_id'))
            ->orderByDesc('id')
            ->get(['id', 'name', 'email', 'whatsapp', 'created_at', 'discarded_at'])
            ->map(fn (IntakeRequest $intake): array => [
                ...$this->present($intake),
                'interview' => $this->presentInterview($intake->activeInterview),
            ]);

        $response = Inertia::render('IntakeRequests', ['requests' => ['data' => $requests->all()]])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function show(Request $request, IntakeRequest $intakeRequest): HttpResponse
    {
        $interview = $intakeRequest->activeInterview()->with('transfer')->first();

        Inertia::encryptHistory();

        $response = Inertia::render('IntakeRequestDetails', [
            'intake' => [...$this->present($intakeRequest), 'reason' => $intakeRequest->reason, 'discard_reason' => $intakeRequest->discard_reason],
            'interview' => $this->presentInterview($interview),
            'last_no_show' => $interview === null && Appointment::query()->where('intake_request_id', $intakeRequest->id)
                ->where('interview_outcome', InterviewOutcome::NoShow->value)->exists(),
            'referral_name' => $interview?->interview_referral_id === null ? null
                : User::query()->whereKey($interview->interview_referral_id)->value('name'),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function discard(Request $request, IntakeRequest $intakeRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [
            'reason.required' => 'Escribe el motivo del descarte.',
            'reason.max' => 'El motivo admite hasta 1000 caracteres.',
        ]);

        DB::transaction(function () use ($intakeRequest, $data): void {
            $intake = IntakeRequest::query()->whereKey($intakeRequest->id)->lockForUpdate()->firstOrFail();

            if ($intake->interviews()->whereNotNull('client_id')->exists()) {
                throw ValidationException::withMessages(['discard' => 'Esta solicitud ya tiene un perfil en Clientes.']);
            }

            if ($intake->discarded_at === null) {
                $intake->forceFill(['discarded_at' => now(), 'discard_reason' => $data['reason']])->save();
            }
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Solicitud descartada.']);

        return to_route('intake.show', $intakeRequest);
    }

    public function createClientFromInterview(Request $request, Appointment $appointment, StaffAccounts $accounts): RedirectResponse
    {
        abort_unless($request->user()?->role === UserRole::Professional
            && $appointment->professional_id === $request->user()->id
            && $appointment->intake_request_id !== null, 404);

        return $this->createClient($request, $appointment->intakeRequest()->firstOrFail(), $accounts, $appointment);
    }

    public function createClient(Request $request, IntakeRequest $intakeRequest, StaffAccounts $accounts, ?Appointment $sourceInterview = null): RedirectResponse
    {
        try {
            $created = DB::transaction(function () use ($intakeRequest, $accounts, $sourceInterview): bool {
                $intake = IntakeRequest::query()->whereKey($intakeRequest->id)->lockForUpdate()->firstOrFail();
                if ($intake->discarded_at !== null) {
                    throw ValidationException::withMessages(['profile' => 'La solicitud fue descartada.']);
                }

                $interview = $intake->activeInterview()->where('status', Appointment::CONFIRMED)->lockForUpdate()->first();

                if ($interview === null) {
                    throw ValidationException::withMessages(['profile' => 'Confirma la entrevista antes de crear el perfil.']);
                }

                abort_if($sourceInterview !== null && $sourceInterview->id !== $interview->id, 404);

                if ($interview->client_id !== null) {
                    return false;
                }

                if (! in_array($interview->interview_outcome, [InterviewOutcome::ContinueCare, InterviewOutcome::Refer], true)) {
                    throw ValidationException::withMessages(['profile' => 'Registra una conclusión de continuidad o derivación antes de crear el perfil.']);
                }

                $destination = $interview->interview_outcome === InterviewOutcome::Refer
                    ? User::query()->where('role', UserRole::Professional->value)->find($interview->interview_referral_id) : null;
                if ($interview->interview_outcome === InterviewOutcome::Refer && $destination === null) {
                    throw ValidationException::withMessages(['profile' => 'El profesional de la derivación ya no está disponible.']);
                }

                $client = $accounts->create($intake->name, $intake->email, UserRole::Applicant);
                $client->forceFill([
                    'assigned_professional_id' => $destination->id ?? $interview->professional_id,
                ])->save();
                ClinicalRecord::query()->where('interview_id', $interview->id)->update(['patient_id' => $client->id]);
                $interview->update(['client_id' => $client->id]);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['profile' => 'Ya existe una cuenta con el correo de esta solicitud. Revisa el directorio de clientes.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $created
            ? 'Perfil creado. Se envió una invitación para activar la cuenta.'
            : 'La entrevista ya tiene un perfil de cliente vinculado.']);

        if ($sourceInterview !== null) {
            return to_route('agenda.showInternalAppointment', $sourceInterview);
        }

        return $request->query('from') === 'intake-list'
            ? to_route('intake.index')
            : to_route('intake.show', $intakeRequest);
    }

    /** @return array{id: int, status: string, client_id: int|null, outcome: string|null, receipt: array{has_receipt: bool, is_pdf: bool}|null}|null */
    private function presentInterview(?Appointment $interview): ?array
    {
        if ($interview === null) {
            return null;
        }

        $transfer = $interview->transfer;

        return [
            'id' => $interview->id,
            'status' => $interview->status,
            'client_id' => $interview->client_id,
            'outcome' => $interview->interview_outcome?->value,
            'receipt' => $transfer === null ? null : [
                'has_receipt' => filled($transfer->receipt_path),
                'is_pdf' => str_ends_with($transfer->receipt_path ?? '', '.pdf'),
            ],
        ];
    }

    /** @return array{id: int, name: string, email: string, whatsapp: string, received_at: string|null, discarded: bool} */
    private function present(IntakeRequest $intake): array
    {
        return [
            'id' => $intake->id,
            'name' => $intake->name,
            'email' => $intake->email,
            'whatsapp' => $intake->whatsapp,
            'discarded' => $intake->discarded_at !== null,
            'received_at' => $intake->created_at?->setTimezone('America/Guayaquil')->format('Y-m-d\TH:i'),
        ];
    }

    public function showReason(IntakeRequest $intakeRequest): JsonResponse
    {
        return response()->json(['reason' => $intakeRequest->reason], headers: ['Cache-Control' => 'private, no-store']);
    }
}
