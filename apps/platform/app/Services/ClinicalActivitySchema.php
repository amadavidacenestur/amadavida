<?php

namespace App\Services;

use App\Enums\ActivityAgeGroup;
use App\Enums\ActivityArea;
use App\Enums\ActivityCategory;
use App\Enums\ActivityDifficulty;
use App\Enums\ActivityEvaluation;
use App\Enums\ActivityModality;
use App\Enums\ActivityScope;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ClinicalActivitySchema
{
    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'area' => ['required', Rule::enum(ActivityArea::class)],
            'category_slug' => ['required', Rule::enum(ActivityCategory::class)],
            'tags' => ['present', 'array', 'list', 'max:30'],
            'tags.*' => ['required', 'string', 'max:60', 'distinct'],
            'modalities' => ['required', 'array', 'list', 'min:1', 'max:4'],
            'modalities.*' => ['required', Rule::enum(ActivityModality::class), 'distinct'],
            'age_groups' => ['required', 'array', 'list', 'min:1', 'max:4'],
            'age_groups.*' => ['required', Rule::enum(ActivityAgeGroup::class), 'distinct'],
            'difficulty_level' => ['required', 'integer', Rule::enum(ActivityDifficulty::class)],
            'estimated_duration_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'suggested_frequency' => ['required', 'string', 'max:150'],
            'materials' => ['present', 'array', 'list', 'max:30'],
            'materials.*' => ['required', 'string', 'max:150', 'distinct'],
            'clinical_objective' => ['required', 'string', 'max:1000'],
            'clinical_instructions' => ['required', 'string', 'max:5000'],
            'patient_instructions' => ['required', 'array', 'list', 'min:1', 'max:30'],
            'patient_instructions.*' => ['required', 'string', 'max:1500'],
            'success_criteria' => ['required', 'string', 'max:1000'],
            'evaluation_type' => ['required', Rule::enum(ActivityEvaluation::class)],
            'contraindications' => ['required', 'string', 'max:1500'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function attributes(array $data, ActivityScope $scope): array
    {
        $profile = Arr::only($data, [
            'tags', 'modalities', 'age_groups', 'difficulty_level', 'estimated_duration_minutes',
            'suggested_frequency', 'materials', 'clinical_objective', 'clinical_instructions',
            'patient_instructions', 'success_criteria', 'evaluation_type', 'contraindications',
        ]);
        foreach (['difficulty_level', 'estimated_duration_minutes'] as $field) {
            $profile[$field] = (int) $profile[$field];
        }

        return [
            'title' => $data['title'],
            'scope' => $scope->value,
            'area' => $data['area'],
            'category_slug' => $data['category_slug'],
            'category' => $data['category_slug'],
            'clinical_profile' => $profile,
            'instructions' => self::formatSteps($data['patient_instructions']),
        ];
    }

    /** @param list<string> $steps */
    private static function formatSteps(array $steps): string
    {
        $lines = [];
        foreach ($steps as $index => $step) {
            $line = preg_replace('/[\r\n]+/', ' ', $step) ?? $step;
            $lines[] = ($index + 1).'. '.addcslashes($line, '\\`*_{}[]<>()#+-!.|>');
        }

        return "[markdown-v1]\n".implode("\n", $lines);
    }
}
