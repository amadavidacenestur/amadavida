<?php

namespace App\Http\Requests;

use App\Enums\ActivityScope;
use App\Enums\UserRole;
use App\Models\TherapeuticActivityTemplate;
use App\Services\ClinicalActivitySchema;
use App\Services\TherapeuticActivityUploads;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveClinicalActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');
        if ($template instanceof TherapeuticActivityTemplate) {
            Gate::authorize('update', $template);
        }

        return true;
    }

    public function scope(): ActivityScope
    {
        return $this->user()?->role === UserRole::Administrator ? ActivityScope::System : ActivityScope::Custom;
    }

    protected function prepareForValidation(): void
    {
        if ($this->structured() && ! $this->isJson()) {
            $this->mergeIfMissing(['tags' => [], 'materials' => []]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...TherapeuticActivityUploads::RULES,
            ...($this->structured() ? ClinicalActivitySchema::rules() : [
                ...TherapeuticActivityTemplate::CONTENT_RULES,
                'category' => TherapeuticActivityTemplate::CATEGORY_RULES,
            ]),
            'scope' => ['sometimes', Rule::enum(ActivityScope::class), Rule::in([$this->scope()->value])],
            'retained_file_ids' => ['nullable', 'array', 'list', 'max:5'],
            'retained_file_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    public function messages(): array
    {
        return TherapeuticActivityTemplate::CONTENT_MESSAGES;
    }

    private function structured(): bool
    {
        $template = $this->route('template');

        return $this->scope() === ActivityScope::System
            || ($template instanceof TherapeuticActivityTemplate && $template->clinical_profile !== null)
            || $this->hasAny(['scope', 'area', 'category_slug', 'patient_instructions']);
    }

    protected function withValidator(Validator $validator): void
    {
        $template = $this->route('template');
        if ($template instanceof TherapeuticActivityTemplate && $template->code !== null && $this->input('area') !== $template->area) {
            $validator->after(fn (Validator $validator) => $validator->errors()
                ->add('area', 'El área de una actividad con código se conserva entre versiones.'));
        }
    }
}
