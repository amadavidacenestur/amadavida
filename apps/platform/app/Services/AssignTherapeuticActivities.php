<?php

namespace App\Services;

use App\Enums\ActivityAssignmentMode;
use App\Enums\ActivityCategory;
use App\Enums\ActivityScope;
use App\Enums\UserRole;
use App\Models\ActivityBatch;
use App\Models\ActivityBatchItem;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityFile;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Notifications\TherapeuticActivityAssigned;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignTherapeuticActivities
{
    /** @param array<string, mixed> $data */
    public function assignMany(User $professional, User $patient, array $data): int
    {
        return DB::transaction(function () use ($professional, $patient, $data): int {
            $patient = User::query()->lockForUpdate()->findOrFail($patient->id);
            abort_unless($professional->role === UserRole::Professional, 403);
            abort_unless($patient->role === UserRole::Applicant && $patient->assigned_professional_id === $professional->id, 404);

            $assignments = ($data['mode'] ?? null) === ActivityAssignmentMode::Protocol->value
                ? $this->assignProtocol($professional, $patient, $data)
                : $this->assignSelection($professional, $patient, $data);

            $first = $assignments[0] ?? throw ValidationException::withMessages([
                'template_ids' => 'Selecciona actividades disponibles para asignar.',
            ]);
            PlatformNotices::send($patient, new TherapeuticActivityAssigned($first->id, count($assignments)));

            return count($assignments);
        }, 3);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<TherapeuticActivity>
     */
    private function assignSelection(User $professional, User $patient, array $data): array
    {
        $ids = $data['template_ids'] ?? [];
        $category = $data['category'] ?? null;
        $query = TherapeuticActivityTemplate::query()->visibleTo($professional)->current()->with('files');
        if (isset($data['mode'])) {
            $query->where('category_slug', $category);
        } elseif ($category !== null) {
            $normalized = ActivityCategory::tryFrom(str_replace('-', '_', $category));
            $query->where(fn ($categories) => $categories->where('category', $category)
                ->when($normalized !== null, fn ($criteria) => $criteria->orWhere('category_slug', $normalized?->value)));
        }
        if ($ids !== []) {
            $query->whereKey($ids);
        }
        $templates = $query->orderBy('id')->lockForUpdate()->get();

        if ($templates->isEmpty() || ($ids !== [] && $templates->count() !== count($ids))) {
            throw ValidationException::withMessages([
                $ids !== [] ? 'template_ids' : 'category' => 'Una o más actividades ya no están disponibles en tu catálogo.',
            ]);
        }

        $overrides = $this->overrides($templates->modelKeys(), $data);
        $assignments = [];
        foreach ($templates as $template) {
            $schedule = $this->schedule($data, $overrides[$template->id] ?? []);
            $assignments[] = $this->create($professional, $patient, $template->title, $template->instructions, $schedule, $template);
        }

        return $assignments;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<TherapeuticActivity>
     */
    private function assignProtocol(User $professional, User $patient, array $data): array
    {
        $batch = ActivityBatch::query()->visibleTo($professional)->with('items.template.files')->whereKey($data['batch_id'])->first();
        if ($batch === null || $batch->items->isEmpty()) {
            throw ValidationException::withMessages(['batch_id' => 'Selecciona un protocolo disponible.']);
        }

        $start = CarbonImmutable::parse($data['starts_on'], AppointmentAvailability::TIMEZONE);
        $overrides = $this->overrides($batch->items->modelKeys(), $data);
        $assignments = [];
        foreach ($batch->items as $item) {
            $template = $item->template;
            if ($template === null || $template->archived_at !== null || ($template->scope !== ActivityScope::System->value && ($batch->professional_id === null || $template->professional_id !== $batch->professional_id)) || $item->suggested_week < 1 || $item->suggested_week > $batch->estimated_weeks) {
                throw ValidationException::withMessages(['batch_id' => 'El protocolo tiene una actividad no disponible.']);
            }

            $override = $overrides[$item->id] ?? [];
            $weekStart = isset($override['starts_on'])
                ? CarbonImmutable::parse($override['starts_on'], AppointmentAvailability::TIMEZONE)
                : $start->addWeeks($item->suggested_week - 1);
            $schedule = $this->schedule([
                ...$data,
                'starts_on' => $weekStart->toDateString(),
                'due_on' => $weekStart->addDays(6)->toDateString(),
            ], $override);
            $assignments[] = $this->create($professional, $patient, $template->title, $template->instructions, $schedule, $template, item: $item);
        }

        return $assignments;
    }

    /**
     * @param  array<int, int|string>  $ids
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    private function overrides(array $ids, array $data): array
    {
        $available = array_fill_keys($ids, true);
        $overrides = [];
        foreach ($data['overrides'] ?? [] as $index => $entry) {
            if (! isset($available[$entry['id']])) {
                throw ValidationException::withMessages(['overrides' => 'La personalización contiene una actividad fuera de la selección.']);
            }

            $overrides[$entry['id']] = [...$entry, 'index' => $index];
        }

        return $overrides;
    }

    /**
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function schedule(array $defaults, array $override): array
    {
        $startsOn = $override['starts_on'] ?? $defaults['starts_on'] ?? null;
        $dueOn = $override['due_on'] ?? $defaults['due_on'] ?? null;
        if ($startsOn !== null && $dueOn !== null && $dueOn < $startsOn) {
            $field = isset($override['index']) ? "overrides.{$override['index']}.due_on" : 'due_on';
            throw ValidationException::withMessages([$field => 'La fecha de entrega debe ser igual o posterior al inicio de la actividad.']);
        }

        $notes = implode("\n\n", array_filter([$defaults['assignment_notes'] ?? null, $override['assignment_notes'] ?? null], filled(...)));

        return [
            'starts_on' => $startsOn,
            'due_on' => $dueOn,
            'frequency' => $override['frequency'] ?? $defaults['frequency'] ?? null,
            'assignment_notes' => $notes !== '' ? $notes : null,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function protocolOptions(User $professional, bool $includeInstructions = false): array
    {
        return array_values(ActivityBatch::query()->visibleTo($professional)->has('items')
            ->whereDoesntHave('items', fn ($items) => $items->whereDoesntHave('template', fn ($template) => $template
                ->whereNull('archived_at')->where(fn ($visible) => $visible->where('scope', ActivityScope::System->value)
                ->orWhereColumn('professional_id', 'activity_batches.professional_id'))))
            ->with('items.template')->orderBy('name')->get()
            ->map(fn (ActivityBatch $batch): array => [
                'id' => $batch->id,
                'name' => $batch->name,
                'description' => $batch->description,
                'weeks' => $batch->estimated_weeks,
                'items' => $batch->items->map(fn (ActivityBatchItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->template?->title,
                    ...($includeInstructions ? ['instructions' => $item->template?->instructions] : []),
                    'week' => $item->suggested_week,
                    'frequency' => $item->frequency ?? $item->template?->clinical_profile['suggested_frequency'] ?? null,
                ])->all(),
            ])->all());
    }

    /**
     * @param  array<string, mixed>  $schedule
     * @param  list<array{name: string, path: string, kind: string}>  $files
     */
    public function create(
        User $professional,
        User $patient,
        string $title,
        string $instructions,
        array $schedule,
        ?TherapeuticActivityTemplate $template,
        array $files = [],
        ?ActivityBatchItem $item = null,
    ): TherapeuticActivity {
        $activity = TherapeuticActivity::query()->create([
            'title' => $title,
            'instructions' => $instructions,
            'due_on' => $schedule['due_on'] ?? null,
            'starts_on' => $schedule['starts_on'] ?? null,
            'frequency' => $schedule['frequency'] ?? $item->frequency ?? $template?->clinical_profile['suggested_frequency'] ?? null,
            'assignment_notes' => $schedule['assignment_notes'] ?? null,
            'activity_batch_item_id' => $item?->id,
            'patient_id' => $patient->id,
            'assigned_by' => $professional->id,
            'template_id' => $template?->id,
        ]);
        $materials = $template?->files->map(fn (TherapeuticActivityFile $file): array => [
            'name' => $file->name,
            'path' => $file->path,
            'kind' => 'material',
        ])->all() ?? [];
        $activity->files()->createMany([...$materials, ...$files]);

        return $activity;
    }
}
