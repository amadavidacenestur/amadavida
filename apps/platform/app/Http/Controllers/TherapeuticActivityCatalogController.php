<?php

namespace App\Http\Controllers;

use App\Enums\ActivityScope;
use App\Enums\UserRole;
use App\Http\Requests\BrowseActivityCatalogRequest;
use App\Http\Requests\SaveClinicalActivityRequest;
use App\Http\Requests\StoreActivityProtocolRequest;
use App\Models\ActivityBatch;
use App\Models\TherapeuticActivityFile;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\BrowseActivityCatalog;
use App\Services\ClinicalActivitySchema;
use App\Services\TherapeuticActivityUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TherapeuticActivityCatalogController extends Controller
{
    public function index(BrowseActivityCatalogRequest $request, BrowseActivityCatalog $catalog, ActivityAssignmentController $assignments): Response
    {
        $professional = $request->user();
        $templates = TherapeuticActivityTemplate::query()->visibleTo($professional);
        $canAssign = $professional->role === UserRole::Professional;
        if ($canAssign && ($request->boolean('batch') || $request->boolean('assign'))) {
            return $assignments->catalog($request);
        }
        $templateId = $request->integer('template');
        $selected = $templateId > 0 ? (clone $templates)->with('files')->findOrFail($templateId) : null;

        $rootId = $selected === null ? null : ($selected->revision_root_id ?? $selected->id);
        $versions = $rootId === null ? [] : (clone $templates)
            ->where(fn ($query) => $query->whereKey($rootId)->orWhere('revision_root_id', $rootId))
            ->orderByDesc('version')->get()->map(fn (TherapeuticActivityTemplate $version): array => [
                'id' => $version->id,
                'version' => $version->version,
            ]);

        Inertia::encryptHistory();
        $response = Inertia::render('TherapeuticActivityCatalog', [
            ...$catalog->handle($professional, $request->validated()),
            'catalogQuery' => $request->validated(),
            'selected' => $selected === null ? null : [
                'id' => $selected->id,
                'title' => $selected->title,
                'scope' => $selected->scope,
                'editable' => $selected->canEdit($professional),
                'deletable' => $professional->can('delete', $selected),
                'duplicable' => $professional->can('duplicate', $selected),
                'clinical' => $selected->clinicalSchema(),
                'version' => $selected->version,
                'current' => $selected->superseded_at === null && $selected->archived_at === null,
                'category' => $selected->category,
                'createdOn' => $selected->created_at?->setTimezone(AppointmentAvailability::TIMEZONE)->toDateString(),
                'instructions' => $selected->instructions,
                'attachments' => $selected->files->map(fn (TherapeuticActivityFile $file): array => [
                    'id' => $file->id,
                    'name' => $file->name,
                ]),
            ],
            'patients' => fn () => $canAssign && $selected !== null && $selected->superseded_at === null && $selected->archived_at === null
                ? User::query()->where('role', UserRole::Applicant->value)->where('assigned_professional_id', $professional->id)
                    ->orderBy('name')->get(['id', 'name'])
                : [],
            'canAssign' => $canAssign,
            'creating' => $request->boolean('new'),
            'editing' => $selected !== null && $selected->canEdit($professional) && $selected->superseded_at === null && $selected->archived_at === null && $request->boolean('edit'),
            'versions' => $versions,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function preview(Request $request, TherapeuticActivityTemplate $template): JsonResponse
    {
        $template = TherapeuticActivityTemplate::query()->visibleTo($request->user())->current()->findOrFail($template->id);
        $clinical = $template->clinical_profile ?? [];

        return response()->json([
            'objective' => $clinical['clinical_objective'] ?? null,
            'clinicalInstructions' => $clinical['clinical_instructions'] ?? null,
            'patientInstructions' => $template->instructions,
            'contraindications' => $clinical['contraindications'] ?? null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function duplicate(Request $request, TherapeuticActivityTemplate $template): RedirectResponse
    {
        Gate::authorize('duplicate', $template);

        $copy = DB::transaction(function () use ($request, $template): TherapeuticActivityTemplate {
            $source = TherapeuticActivityTemplate::query()->visibleTo($request->user())->lockForUpdate()->with('files')->findOrFail($template->id);
            Gate::authorize('duplicate', $source);
            $copy = TherapeuticActivityTemplate::query()->create([
                ...$source->only(['title', 'instructions', 'category', 'area', 'category_slug', 'clinical_profile']),
                'professional_id' => $request->user()->id,
                'scope' => ActivityScope::Custom->value,
            ]);
            $this->assignCode($copy);
            $copy->files()->createMany($source->files->map(fn (TherapeuticActivityFile $file) => $file->only(['name', 'path', 'kind']))->all());

            return $copy;
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Copia privada creada. Puedes personalizarla.']);

        return to_route('therapeuticActivityCatalog.index', ['template' => $copy->id, 'edit' => 1]);
    }

    public function destroy(TherapeuticActivityTemplate $template): RedirectResponse
    {
        Gate::authorize('delete', $template);
        DB::transaction(function () use ($template): void {
            $rootId = $template->revision_root_id ?? $template->id;
            $versions = TherapeuticActivityTemplate::query()->where(fn ($query) => $query->whereKey($rootId)
                ->orWhere('revision_root_id', $rootId));
            $versions->lockForUpdate()->get();
            $versions->update(['archived_at' => now()]);
        }, 3);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad retirada del catálogo.']);

        return back();
    }

    public function storeProtocol(StoreActivityProtocolRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $data = $request->validated();
        DB::transaction(function () use ($actor, $data): void {
            $ids = array_column($data['items'], 'template_id');
            $available = TherapeuticActivityTemplate::query()->visibleTo($actor)->current()->whereKey($ids)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if (array_diff($ids, $available) !== []) {
                throw ValidationException::withMessages(['items' => 'Una o más actividades ya no están disponibles.']);
            }
            $items = $data['items'];
            usort($items, fn (array $left, array $right) => $left['suggested_week'] <=> $right['suggested_week']);
            $prefix = $data['area'] === 'psicologia' ? 'PSI' : 'PSR';
            $batch = ActivityBatch::query()->create([
                'code' => "LOT-{$prefix}-".Str::ulid(),
                'name' => $data['name'],
                'description' => $data['description'],
                'area' => $data['area'],
                'category' => $data['category'],
                'professional_id' => $actor->id,
                'estimated_weeks' => max([1, ...array_column($items, 'suggested_week')]),
            ]);
            foreach ($items as $index => $item) {
                $batch->items()->create([...$item, 'order' => $index + 1]);
            }
        }, 3);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Protocolo guardado en tu catálogo.']);

        return back();
    }

    public function store(SaveClinicalActivityRequest $request, TherapeuticActivityUploads $uploads): RedirectResponse
    {
        $actor = $request->user();
        $scope = $request->scope();
        $data = $request->validated();

        $uploads->store(array_values($data['attachments'] ?? []), 'material', function (array $files) use ($actor, $scope, $data): void {
            $template = TherapeuticActivityTemplate::query()->create([
                ...$this->contentAttributes($data, $scope),
                'professional_id' => $scope === ActivityScope::Custom ? $actor->id : null,
            ]);
            $this->assignCode($template);
            $template->files()->createMany($files);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Actividad guardada en el catálogo.']);

        return to_route('therapeuticActivityCatalog.index');
    }

    public function updateCategory(Request $request, TherapeuticActivityTemplate $template): RedirectResponse
    {
        Gate::authorize('update', $template);
        if ($template->clinical_profile !== null) {
            throw ValidationException::withMessages(['category' => 'Selecciona una categoría de la taxonomía desde el editor de la actividad.']);
        }

        $data = $request->validate([
            'category' => ['present', ...TherapeuticActivityTemplate::CATEGORY_RULES],
        ]);
        $version = DB::transaction(fn () => $this->createVersion($template, $data), 3);

        return $this->versionSaved($version);
    }

    public function update(SaveClinicalActivityRequest $request, TherapeuticActivityTemplate $template, TherapeuticActivityUploads $uploads): RedirectResponse
    {
        Gate::authorize('update', $template);
        $scope = ActivityScope::from($template->scope);
        $data = $request->validated();

        $version = $template;
        $uploads->store(array_values($data['attachments'] ?? []), 'material', function (array $files) use ($template, $scope, $data, &$version): void {
            $version = $this->createVersion($template, $this->contentAttributes($data, $scope), $data['retained_file_ids'] ?? [], $files);
        });

        return $this->versionSaved($version);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function contentAttributes(array $data, ActivityScope $scope): array
    {
        return isset($data['area']) ? ClinicalActivitySchema::attributes($data, $scope) : [
            'scope' => $scope->value,
            'title' => $data['title'],
            'category' => $data['category'] ?? null,
            'instructions' => $data['instructions'],
        ];
    }

    private function assignCode(TherapeuticActivityTemplate $template): void
    {
        if ($template->area !== null && $template->code === null) {
            $prefix = $template->area === 'psicologia' ? 'PSI' : 'PSR';
            $template->update(['code' => sprintf('ACT-%s-%03d', $prefix, 100 + ($template->revision_root_id ?? $template->id))]);
        }
    }

    /**
     * @param  array<string, mixed>  $changes
     * @param  list<int>|null  $retainedFileIds
     * @param  list<array{name: string, path: string, kind: string}>  $files
     */
    private function createVersion(TherapeuticActivityTemplate $template, array $changes, ?array $retainedFileIds = null, array $files = []): TherapeuticActivityTemplate
    {
        $current = TherapeuticActivityTemplate::query()->lockForUpdate()->findOrFail($template->id);
        if ($current->superseded_at !== null || $current->archived_at !== null) {
            throw ValidationException::withMessages(['version' => 'Ya existe una versión más reciente. Abre la versión vigente para editarla.']);
        }

        $retained = $current->files()->when($retainedFileIds !== null, fn ($query) => $query->whereKey($retainedFileIds))->get();
        if ($retainedFileIds !== null && $retained->count() !== count($retainedFileIds)) {
            throw ValidationException::withMessages(['attachments' => 'Conserva solo archivos de esta versión.']);
        }
        if ($retained->count() + count($files) > 5) {
            throw ValidationException::withMessages(['attachments' => 'Puedes conservar hasta 5 adjuntos en la actividad.']);
        }

        $version = new TherapeuticActivityTemplate(array_replace($current->only(['professional_id', 'title', 'category', 'instructions', 'scope', 'area', 'category_slug', 'code', 'clinical_profile']), $changes));
        $version->forceFill([
            'revision_root_id' => $current->revision_root_id ?? $current->id,
            'version' => $current->version + 1,
        ])->save();
        $this->assignCode($version);
        $version->files()->createMany([
            ...$retained->map(fn (TherapeuticActivityFile $file): array => [
                'name' => $file->name, 'path' => $file->path, 'kind' => $file->kind,
            ])->all(),
            ...$files,
        ]);
        $current->forceFill(['superseded_at' => now()])->save();

        return $version;
    }

    private function versionSaved(TherapeuticActivityTemplate $version): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Nueva versión de la actividad guardada.']);

        return to_route('therapeuticActivityCatalog.index', ['template' => $version->id]);
    }

    public function download(Request $request, TherapeuticActivityTemplate $template, TherapeuticActivityFile $file): StreamedResponse
    {
        abort_unless(($template->scope === ActivityScope::System->value || $template->canEdit($request->user())) && $file->template_id === $template->id, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->name, ['Cache-Control' => 'private, no-store']);
    }
}
