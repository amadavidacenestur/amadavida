<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreActivityAssignmentRequest;
use App\Http\Requests\StoreActivityBatchAssignmentRequest;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityFile;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Notifications\TherapeuticActivityAssigned;
use App\Services\AppointmentAvailability;
use App\Services\AssignTherapeuticActivities;
use App\Services\PlatformNotices;
use App\Services\TherapeuticActivityUploads;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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

    public function patient(Request $request, User $patient, ActivityAssignmentController $assignments): Response
    {
        $this->authorizeProfessional($request->user(), $patient);

        if ($request->integer('template') > 0 || in_array($request->query('assign'), ['one', 'batch'], true)) {
            return $assignments->patient($request, $patient);
        }

        return $this->show($request, $patient, true);
    }

    public function store(StoreActivityAssignmentRequest $request, User $patient, TherapeuticActivityUploads $uploads, AssignTherapeuticActivities $assignments): RedirectResponse
    {
        $professional = $request->user();
        $this->authorizeProfessional($professional, $patient);
        $data = $request->validated();

        $uploads->store(array_values($data['attachments'] ?? []), 'material', function (array $files) use ($patient, $professional, $data, $assignments): void {
            $lockedPatient = User::query()->lockForUpdate()->findOrFail($patient->id);
            $this->authorizeProfessional($professional, $lockedPatient);
            $template = isset($data['template_id']) ? TherapeuticActivityTemplate::query()
                ->visibleTo($professional)->current()->with('files')->lockForUpdate()->findOrFail((int) $data['template_id']) : null;
            $activity = $assignments->create(
                $professional,
                $lockedPatient,
                $template->title ?? $data['title'],
                $template->instructions ?? $data['instructions'],
                $data,
                $template,
                $files,
            );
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

    public function storeBatch(StoreActivityBatchAssignmentRequest $request, User $patient, AssignTherapeuticActivities $assignments): RedirectResponse
    {
        $professional = $request->user();
        $this->authorizeProfessional($professional, $patient);
        $count = $assignments->assignMany($professional, $patient, $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => $count === 1 ? 'Actividad asignada.' : "Se asignaron {$count} actividades."]);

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
            if ($locked->starts_on?->toDateString() > CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString()) {
                throw ValidationException::withMessages(['progress_note' => 'Podrás registrar tu avance desde la fecha de inicio.']);
            }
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

        return to_route('therapeuticActivities.own', ['activity' => $activity->id]);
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
        $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString();
        $activities = TherapeuticActivity::query()->where('patient_id', $patient->id)
            ->orderByRaw('case when completed_at is null then 0 else 1 end')
            ->latest()->latest('id')->with(['files', 'template'])->get()->map(fn (TherapeuticActivity $activity): array => [
                'id' => $activity->id,
                'code' => $activity->template?->code,
                'scope' => $activity->template?->scope,
                'category' => $activity->template?->category,
                'duration' => $activity->template?->clinical_profile['estimated_duration_minutes'] ?? null,
                'templateVersion' => $activity->template?->version,
                ...($professional ? ['clinical' => $activity->template?->clinicalSchema()] : []),
                'title' => $activity->title,
                'instructions' => $activity->instructions,
                'attachments' => $activity->files->map(fn (TherapeuticActivityFile $file): array => [
                    'id' => $file->id, 'name' => $file->name, 'kind' => $file->kind,
                ]),
                'startsOn' => $activity->starts_on?->toDateString(),
                'canReport' => $activity->completed_at === null && ($activity->starts_on === null || $activity->starts_on->toDateString() <= $today),
                'frequency' => $activity->frequency,
                'assignmentNotes' => $activity->assignment_notes,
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
            'protocols' => $professional ? AssignTherapeuticActivities::protocolOptions($request->user()) : [],
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
