<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\IntakeRequest;
use App\Models\User;
use App\Notifications\FirstContactReceived;
use App\Notifications\PlatformPush;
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

            User::query()->where('role', UserRole::Assistant->value)->whereNotNull('email_verified_at')
                ->eachById(function (User $assistant) use ($intake): void {
                    $assistant->notify(new FirstContactReceived($intake->id));

                    if (PlatformPush::configured() && $assistant->pushSubscriptions()->exists()) {
                        $assistant->notify((new PlatformPush)->afterCommit());
                    }
                });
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
        $requests = IntakeRequest::query()->orderByDesc('id')->get(['id', 'name', 'email', 'whatsapp', 'created_at'])
            ->map($this->present(...));

        $response = Inertia::render('IntakeRequests', ['requests' => ['data' => $requests->all()]])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function show(Request $request, IntakeRequest $intakeRequest): HttpResponse
    {
        Inertia::encryptHistory();

        $response = Inertia::render('IntakeRequestDetails', [
            'intake' => [...$this->present($intakeRequest), 'reason' => $intakeRequest->reason],
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return array{id: int, name: string, email: string, whatsapp: string, received_at: string|null} */
    private function present(IntakeRequest $intake): array
    {
        return [
            'id' => $intake->id,
            'name' => $intake->name,
            'email' => $intake->email,
            'whatsapp' => $intake->whatsapp,
            'received_at' => $intake->created_at?->setTimezone('America/Guayaquil')->format('Y-m-d\TH:i'),
        ];
    }

    public function showReason(IntakeRequest $intakeRequest): JsonResponse
    {
        return response()->json(['reason' => $intakeRequest->reason], headers: ['Cache-Control' => 'private, no-store']);
    }
}
