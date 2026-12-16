<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Consent;
use App\Models\User;
use App\Notifications\ConsentAssigned;
use App\Notifications\ConsentAssignmentMail;
use App\Notifications\ConsentSubmissionMail;
use App\Notifications\ConsentSubmitted;
use App\Services\PlatformNotices;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ConsentController extends Controller
{
    public function index(Request $request): Response
    {
        $actor = $this->actor($request);
        $professional = $actor->role === UserRole::Professional;

        Inertia::encryptHistory();

        $response = Inertia::render('Consents', [
            'professional' => $professional,
            'openAssignment' => $professional && $request->boolean('assign'),
            'clients' => $professional ? $this->clients($actor)->orderBy('name')->get(['id', 'name']) : [],
            'consents' => Consent::query()->whereIn('client_id', $this->clients($actor)->select('id'))
                ->whereNotExists(fn ($later) => $later->selectRaw('1')->from('consents as later')
                    ->whereRaw('later.series_id = COALESCE(consents.series_id, consents.id)')
                    ->whereColumn('later.id', '>', 'consents.id'))
                ->latest('id')->get()->map($this->present(...)),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function show(Request $request, Consent $consent): Response
    {
        $actor = $this->actor($request);
        $this->authorizeConsent($actor, $consent);
        $root = $consent->series_id ?? $consent->id;
        $records = Consent::query()->where('client_id', $consent->client_id)
            ->where(fn ($query) => $query->whereKey($root)->orWhere('series_id', $root))
            ->latest('id')->get();
        $actors = User::query()->whereKey($records->pluck('assigned_by')->merge($records->pluck('submitted_by'))
            ->filter()->unique()->values()->all())->pluck('name', 'id');
        Inertia::encryptHistory();

        $response = Inertia::render('ConsentDetails', [
            'consent' => $this->present($consent),
            'professional' => $actor->role === UserRole::Professional,
            'current' => $records->first()?->id === $consent->id,
            'history' => $records->map(fn (Consent $entry): array => [
                ...$this->present($entry),
                'assignedBy' => $entry->assigner_name ?? $actors->get($entry->assigned_by),
                'submittedBy' => $entry->submitted_by === null ? null : $actors->get($entry->submitted_by),
                'assignedAt' => $entry->created_at?->toISOString(),
                'instructions' => $entry->instructions,
                'reviewedBy' => $entry->reviewer_name,
            ]),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function review(Request $request, Consent $consent): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->role === UserRole::Professional, 403);
        $this->authorizeConsent($actor, $consent);
        DB::transaction(function () use ($actor, $consent): void {
            $client = $this->clients($actor)->lockForUpdate()->findOrFail($consent->client_id);
            $root = $consent->series_id ?? $consent->id;
            Consent::query()->lockForUpdate()->findOrFail($root);
            $latest = Consent::query()->where('client_id', $client->id)
                ->where(fn ($query) => $query->whereKey($root)->orWhere('series_id', $root))->latest('id')->firstOrFail();

            if ($latest->id !== $consent->id || $latest->submitted_at === null) {
                throw ValidationException::withMessages(['review' => 'Solo se puede revisar la entrega vigente.']);
            }
            if ($latest->reviewed_at !== null) {
                return;
            }
            $latest->forceFill([
                'reviewed_by' => $actor->id,
                'reviewer_name' => $actor->name,
                'reviewed_at' => now(),
            ])->save();
            PlatformNotices::send($client, new ConsentAssigned($latest->id, reviewed: true));
            $client->notify((new ConsentAssignmentMail($latest->id, reviewed: true))->afterCommit());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consentimiento revisado.']);

        return to_route('consents.show', $consent);
    }

    public function requestAgain(Request $request, Consent $consent): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->role === UserRole::Professional, 403);
        $this->authorizeConsent($actor, $consent);
        $data = $request->validate(['instructions' => ['required', 'string', 'max:1000']], [
            'instructions.required' => 'Indica qué debe corregir o volver a entregar el cliente.',
            'instructions.max' => 'Las indicaciones admiten hasta 1000 caracteres.',
        ]);

        $next = DB::transaction(function () use ($actor, $consent, $data): Consent {
            $client = $this->clients($actor)->lockForUpdate()->findOrFail($consent->client_id);
            $root = $consent->series_id ?? $consent->id;
            Consent::query()->lockForUpdate()->findOrFail($root);
            $latest = Consent::query()->where('client_id', $client->id)
                ->where(fn ($query) => $query->whereKey($root)->orWhere('series_id', $root))->latest('id')->firstOrFail();
            if ($latest->id !== $consent->id || $latest->submitted_at === null) {
                throw ValidationException::withMessages(['instructions' => 'Esta solicitud ya tiene una entrega pendiente o fue reemplazada.']);
            }

            $next = Consent::query()->create([
                'client_id' => $client->id,
                'assigned_by' => $actor->id,
                'assigner_name' => $actor->name,
                'patient_name' => $latest->patient_name,
                'template' => $latest->template,
                'version' => $latest->version,
                'series_id' => $root,
                'instructions' => $data['instructions'],
            ]);
            $this->notifyAssignment($client, $next);

            return $next;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Se solicitó una nueva entrega.']);

        return to_route('consents.show', $next);
    }

    /** @return array{id: int, patient: string, template: string, version: string, signatureType: ?string, signers: ?string, submittedAt: ?string, reviewedAt: ?string} */
    private function present(Consent $consent): array
    {
        return [
            'id' => $consent->id,
            'patient' => $consent->patient_name,
            'template' => $consent->template,
            'version' => $consent->version,
            'signatureType' => $consent->signature_type,
            'signers' => $consent->signers,
            'submittedAt' => $consent->submitted_at?->toISOString(),
            'reviewedAt' => $consent->reviewed_at?->toISOString(),
        ];
    }

    private function notifyAssignment(User $client, Consent $consent): void
    {
        PlatformNotices::send($client, new ConsentAssigned($consent->id));
        $client->notify((new ConsentAssignmentMail($consent->id))->afterCommit());
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->role === UserRole::Professional, 403);
        $data = $request->validate([
            'client_id' => ['required', 'integer'],
            'template' => ['required', Rule::in([Consent::ADULT, Consent::CHILD_ADOLESCENT])],
            'patient_name' => ['required_if:template,'.Consent::CHILD_ADOLESCENT, 'nullable', 'string', 'max:180'],
            'representative_confirmed' => ['accepted_if:template,'.Consent::CHILD_ADOLESCENT],
        ], [
            'client_id.required' => 'Selecciona una cuenta.',
            'patient_name.required_if' => 'Ingresa el nombre del menor.',
            'representative_confirmed.accepted_if' => 'Confirma que autorizaste a esta cuenta como representante.',
        ]);

        DB::transaction(function () use ($actor, $data): void {
            $client = $this->clients($actor)->lockForUpdate()->findOrFail((int) $data['client_id']);
            $consent = Consent::query()->create([
                'client_id' => $client->id,
                'assigned_by' => $actor->id,
                'assigner_name' => $actor->name,
                'patient_name' => $data['template'] === Consent::ADULT ? $client->name : $data['patient_name'],
                'template' => $data['template'],
                'version' => Consent::TEMPLATE_VERSION,
            ]);
            $this->notifyAssignment($client, $consent);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consentimiento asignado.']);

        return to_route('consents.index');
    }

    public function template(Request $request, Consent $consent): Response
    {
        $this->authorizeConsent($this->actor($request), $consent);
        $file = resource_path("consents/{$consent->version}/{$consent->template}.pdf");
        abort_unless(is_file($file), 404);

        if ($request->boolean('download')) {
            abort_unless($request->user()->role === UserRole::Applicant, 403);

            return response()->download($file, 'consentimiento-informado.pdf', [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return response()->file($file, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function submit(Request $request, Consent $consent): RedirectResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->role === UserRole::Applicant, 403);
        $this->authorizeConsent($actor, $consent);

        $data = $request->validate([
            'signature_type' => ['required', Rule::in(['electronic', 'handwritten'])],
            'signers' => [Rule::requiredIf($consent->template === Consent::CHILD_ADOLESCENT), 'nullable', 'string', 'max:500'],
            'document' => ['required', File::types(['pdf'])->max('5mb'), 'extensions:pdf'],
        ], [
            'signature_type.required' => 'Selecciona el tipo de firma.',
            'signers.required' => 'Indica quién firmó el documento.',
            'document.required' => 'Adjunta el PDF firmado.',
            'document.mimes' => 'El documento debe ser un PDF.',
            'document.extensions' => 'El documento debe tener extensión PDF.',
            'document.max' => 'El PDF admite hasta 5 MB.',
        ]);

        $document = $request->file('document');
        abort_unless($document instanceof UploadedFile, 422);
        $path = $document->store('signed-consents', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['document' => 'No se pudo guardar el PDF. Intenta nuevamente.']);
        }

        try {
            DB::transaction(function () use ($actor, $consent, $data, $path): void {
                $current = Consent::query()->lockForUpdate()->findOrFail($consent->id);
                if ($current->submitted_at !== null) {
                    throw ValidationException::withMessages(['document' => 'Este consentimiento ya se entregó.']);
                }
                $current->forceFill([
                    'submitted_by' => $actor->id,
                    'signers' => $current->template === Consent::ADULT ? $current->patient_name : $data['signers'],
                    'signature_type' => $data['signature_type'],
                    'signed_path' => $path,
                    'submitted_at' => now(),
                ])->save();
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        $professional = User::query()->where('role', UserRole::Professional->value)
            ->whereKey($actor->fresh()?->assigned_professional_id)->first();
        if ($professional !== null) {
            PlatformNotices::send($professional, new ConsentSubmitted($consent->id));
            $professional->notify((new ConsentSubmissionMail($consent->id))->afterCommit());
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Consentimiento entregado.']);

        return $request->boolean('detail') ? to_route('consents.show', $consent) : to_route('consents.index');
    }

    public function signed(Request $request, Consent $consent): Response
    {
        $this->authorizeConsent($this->actor($request), $consent);

        return $this->signedFile($consent, 'attachment');
    }

    public function preview(Request $request, Consent $consent): Response
    {
        $this->authorizeConsent($this->actor($request), $consent);

        return $this->signedFile($consent, 'inline');
    }

    private function signedFile(Consent $consent, string $disposition): Response
    {
        abort_unless($consent->signed_path !== null && Storage::disk('local')->exists($consent->signed_path), 404);

        return Storage::disk('local')->response($consent->signed_path, 'consentimiento-firmado.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ], $disposition);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User && in_array($user->role, [UserRole::Professional, UserRole::Applicant], true), 403);

        return $user;
    }

    /** @return Builder<User> */
    private function clients(User $actor): Builder
    {
        return User::query()->where('role', UserRole::Applicant->value)
            ->when($actor->role === UserRole::Professional,
                fn ($query) => $query->where('assigned_professional_id', $actor->id),
                fn ($query) => $query->whereKey($actor->id));
    }

    private function authorizeConsent(User $actor, Consent $consent): void
    {
        abort_unless($this->clients($actor)->whereKey($consent->client_id)->exists(), 404);
    }
}
