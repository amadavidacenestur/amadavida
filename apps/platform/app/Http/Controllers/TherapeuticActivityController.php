<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityFile;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Notifications\TherapeuticActivityAssigned;
use App\Services\AppointmentAvailability;
use App\Services\PlatformNotices;
use App\Services\TherapeuticActivityUploads;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TherapeuticActivityController extends Controller
{
    public function own(Request $request): Response
    {
        $patient = $request->user();
        abort_unless($patient->role === UserRole::Applicant, 403);

        return $this->show($request, $patient, false);
    }

    public function patient(Request $request, User $patient): Response
    {
        $this->authorizeProfessional($request->user(), $patient);

        return $this->show($request, $patient, true);
    }

    public function store(Request $request, User $patient, TherapeuticActivityUploads $uploads): RedirectResponse
    {
        $professional = $request->user();
        $this->authorizeProfessional($professional, $patient);
        $usesTemplate = $request->filled('template_id');
        $data = $request->validate([
            ...TherapeuticActivityUploads::RULES,
            'template_id' => ['nullable', 'integer'],
            'save_template' => ['sometimes', 'boolean'],
            'title' => [Rule::excludeIf($usesTemplate), 'required', 'string', 'max:150'],
            'instructions' => [Rule::excludeIf($usesTemplate), 'required', 'string', 'max:5000'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString()],
        ], [
            'title.*' => 'Escribe un título de hasta 150 caracteres.',
            'instructions.*' => 'Escribe las instrucciones de la actividad (hasta 5000 caracteres).',
            'due_on.*' => 'Selecciona una fecha válida, desde hoy en adelante.',
        ]);

        $uploads->store(array_values($data['attachments'] ?? []), 'material', function (array $files) use ($patient, $professional, $data): void {
            $lockedPatient = User::query()->lockForUpdate()->findOrFail($patient->id);
            $this->authorizeProfessional($professional, $lockedPatient);
            $template = isset($data['template_id']) ? TherapeuticActivityTemplate::query()
                ->where('professional_id', $professional->id)->with('files')->findOrFail((int) $data['template_id']) : null;
            $activity = TherapeuticActivity::query()->create([
                'title' => $template->title ?? $data['title'],
                'instructions' => $template->instructions ?? $data['instructions'],
                'due_on' => $data['due_on'] ?? null,
                'patient_id' => $lockedPatient->id,
                'assigned_by' => $professional->id,
            ]);
            $materials = $template?->files->map(fn (TherapeuticActivityFile $file): array => [
                'name' => $file->name, 'path' => $file->path, 'kind' => 'material',
            ])->all() ?? [];
            $activity->files()->createMany([...$materials, ...$files]);
            if ($template === null && ($data['save_template'] ?? false)) {
                TherapeuticActivityTemplate::query()->create([
                    'professional_id' => $professional->id,
                    'title' => $activity->title,
                    'instructions' => $activity->instructions,
                ])->files()->createMany($files);
            }
            PlatformNotices::send($lockedPatient, new TherapeuticActivityAssigned($activity->id));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad asignada.']);

        return to_route('therapeuticActivities.patient', $patient);
    }

    public function update(Request $request, TherapeuticActivity $activity, TherapeuticActivityUploads $uploads): RedirectResponse
    {
        $patient = $request->user();
        abort_unless($patient->role === UserRole::Applicant && $activity->patient_id === $patient->id, 404);
        $data = $request->validate([
            ...TherapeuticActivityUploads::RULES,
            'progress_note' => ['nullable', 'string', 'max:5000'],
            'completed' => ['required', 'boolean'],
        ], ['progress_note.max' => 'El avance admite hasta 5000 caracteres.']);

        $uploads->store(array_values($data['attachments'] ?? []), 'progress', function (array $files) use ($patient, $activity, $data): void {
            $locked = TherapeuticActivity::query()->where('patient_id', $patient->id)->lockForUpdate()->findOrFail($activity->id);
            if ($locked->completed_at !== null) {
                throw ValidationException::withMessages(['progress_note' => 'Esta actividad ya está completada.']);
            }

            $locked->update([
                'progress' => $data['progress_note'] ?? null,
                'completed_at' => $data['completed'] ? now() : null,
            ]);
            $locked->files()->createMany($files);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $data['completed'] ? 'Actividad completada.' : 'Avance guardado.']);

        return to_route('therapeuticActivities.own');
    }

    public function review(Request $request, User $patient, TherapeuticActivity $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $patient, $activity): void {
            $lockedPatient = User::query()->lockForUpdate()->findOrFail($patient->id);
            $this->authorizeProfessional($request->user(), $lockedPatient);
            $locked = TherapeuticActivity::query()->where('patient_id', $lockedPatient->id)
                ->whereNotNull('completed_at')->lockForUpdate()->findOrFail($activity->id);
            if ($locked->reviewed_at === null) {
                $locked->reviewed_at = now();
                $locked->save();
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad marcada como revisada.']);

        return to_route('therapeuticActivities.patient', ['patient' => $patient, 'activity' => $activity->id]);
    }

    public function download(Request $request, TherapeuticActivity $activity, TherapeuticActivityFile $file): StreamedResponse
    {
        $actor = $request->user();
        abort_unless($file->activity_id === $activity->id, 404);
        if ($actor->role === UserRole::Professional) {
            $this->authorizeProfessional($actor, User::query()->findOrFail($activity->patient_id));
        } else {
            abort_unless($actor->role === UserRole::Applicant && $actor->id === $activity->patient_id, 404);
        }

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->name, ['Cache-Control' => 'private, no-store']);
    }

    private function authorizeProfessional(User $professional, User $patient): void
    {
        abort_unless($professional->role === UserRole::Professional, 403);
        abort_unless($patient->role === UserRole::Applicant && $patient->assigned_professional_id === $professional->id, 404);
    }

    private function show(Request $request, User $patient, bool $professional): Response
    {
        $activities = TherapeuticActivity::query()->where('patient_id', $patient->id)
            ->orderByRaw('case when completed_at is null then 0 else 1 end')
            ->latest()->latest('id')->with('files')->get()->map(fn (TherapeuticActivity $activity): array => [
                'id' => $activity->id,
                'title' => $activity->title,
                'instructions' => $activity->instructions,
                'attachments' => $activity->files->map(fn (TherapeuticActivityFile $file): array => [
                    'id' => $file->id, 'name' => $file->name, 'kind' => $file->kind,
                ]),
                'dueOn' => $activity->due_on?->toDateString(),
                'progress' => $activity->progress,
                'assignedOn' => $activity->created_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                'reviewedOn' => $activity->reviewed_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                'completedOn' => $activity->completed_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
            ]);

        Inertia::encryptHistory();
        $response = Inertia::render('TherapeuticActivities', [
            'patient' => $professional ? $patient->only(['id', 'name']) : null,
            'activities' => $activities,
            'selectedActivityId' => $request->integer('activity') ?: null,
            'templates' => $professional ? TherapeuticActivityTemplate::query()
                ->where('professional_id', $request->user()->id)->latest('id')->withCount('files')->get()
                ->map(fn (TherapeuticActivityTemplate $template): array => [
                    'id' => $template->id, 'title' => $template->title,
                    'instructions' => $template->instructions, 'fileCount' => $template->files_count,
                ]) : [],
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
