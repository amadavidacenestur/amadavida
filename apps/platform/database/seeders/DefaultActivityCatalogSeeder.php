<?php

namespace Database\Seeders;

use App\Enums\ActivityArea;
use App\Enums\ActivityCategory;
use App\Enums\ActivityScope;
use App\Models\ActivityBatch;
use App\Models\ActivityBatchItem;
use App\Models\TherapeuticActivity;
use App\Models\TherapeuticActivityTemplate;
use App\Services\ClinicalActivitySchema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DefaultActivityCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(File::get(database_path('data/default_activities.json')), true, flags: JSON_THROW_ON_ERROR);
        $rules = [
            ...ClinicalActivitySchema::rules(),
            'code' => ['required', 'regex:/^ACT-(PSI|PSR)-[0-9]{3}$/D'],
            'scope' => ['required', Rule::enum(ActivityScope::class), Rule::in([ActivityScope::System->value])],
        ];
        Validator::validate(['activities' => $catalog], [
            'activities' => ['required', 'array', 'list'],
        ]);
        $entryRules = [
            'activity' => ['required', 'array:'.implode(',', array_keys($rules))],
            ...collect($rules)->mapWithKeys(fn ($rule, $field) => ["activity.{$field}" => $rule])->all(),
        ];

        DB::transaction(function () use ($catalog, $entryRules): void {
            $codes = [];
            foreach ($catalog as $entry) {
                $activity = Validator::validate(['activity' => $entry], $entryRules)['activity'];
                $prefix = $activity['area'] === 'psicologia' ? 'ACT-PSI-' : 'ACT-PSR-';
                if (! str_starts_with($activity['code'], $prefix)) {
                    throw ValidationException::withMessages(['activities' => 'El código de actividad no coincide con el área.']);
                }
                if (isset($codes[$activity['code']])) {
                    throw ValidationException::withMessages(['activities' => 'Hay códigos de actividad duplicados.']);
                }
                $codes[$activity['code']] = true;

                $identity = ['scope' => ActivityScope::System->value, 'code' => $activity['code']];
                $current = TherapeuticActivityTemplate::query()->where($identity)->current()->lockForUpdate()->first();
                if ($current !== null && ($current->version > 1
                    || TherapeuticActivity::query()->where('template_id', $current->id)->exists()
                    || ActivityBatchItem::query()->where('template_id', $current->id)->exists())) {
                    continue;
                }

                TherapeuticActivityTemplate::query()->updateOrCreate(
                    $identity,
                    ClinicalActivitySchema::attributes($activity, ActivityScope::System),
                );
            }

            $this->seedProtocols();
        });
    }

    private function seedProtocols(): void
    {
        $protocols = [
            [
                'code' => 'LOT-PSI-001',
                'name' => 'Protocolo inicial de regulación emocional',
                'area' => ActivityArea::Psychology->value,
                'category' => ActivityCategory::EmotionalRegulation->value,
                'description' => 'Reconocer señales de activación y practicar estrategias de regulación con supervisión profesional.',
                'activities' => ['ACT-PSI-009', 'ACT-PSI-001', 'ACT-PSI-002', 'ACT-PSI-003'],
            ],
            [
                'code' => 'LOT-PSR-001',
                'name' => 'Protocolo inicial de organización de tareas cotidianas',
                'area' => ActivityArea::Psychorehabilitation->value,
                'category' => ActivityCategory::NeuropsychologicalRehabilitation->value,
                'description' => 'Practicar apoyos externos, adaptar el entorno y aplicar una rutina de planificación en una tarea funcional.',
                'activities' => ['ACT-PSR-004', 'ACT-PSR-002', 'ACT-PSR-001', 'ACT-PSR-003'],
            ],
        ];

        foreach ($protocols as $definition) {
            $codes = $definition['activities'];
            unset($definition['activities']);
            $batch = ActivityBatch::query()->firstOrCreate(['code' => $definition['code']], [
                ...$definition, 'estimated_weeks' => count($codes),
            ]);

            foreach ($codes as $index => $code) {
                if ($batch->items()->where('order', $index + 1)->exists()) {
                    continue;
                }
                $template = TherapeuticActivityTemplate::query()->where('scope', ActivityScope::System->value)
                    ->where('code', $code)->whereNull('superseded_at')->sole();
                $batch->items()->firstOrCreate(['order' => $index + 1], [
                    'template_id' => $template->id,
                    'suggested_week' => $index + 1,
                ]);
            }
        }
    }
}
