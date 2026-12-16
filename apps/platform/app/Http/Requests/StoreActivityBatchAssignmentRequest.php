<?php

namespace App\Http\Requests;

use App\Enums\ActivityAssignmentMode;
use App\Enums\ActivityCategory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreActivityBatchAssignmentRequest extends StoreActivityAssignmentRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...StoreActivityAssignmentRequest::scheduleRules(),
            'overrides' => ['sometimes', 'array', 'list', 'max:250'],
            'overrides.*' => ['required', 'array:id,starts_on,due_on,frequency,assignment_notes'],
            'overrides.*.id' => ['required', 'integer', 'min:1', 'distinct'],
            ...collect(StoreActivityAssignmentRequest::scheduleRules())
                ->mapWithKeys(fn (array $rules, string $field) => ["overrides.*.{$field}" => $rules])->all(),
            'mode' => ['sometimes', Rule::enum(ActivityAssignmentMode::class)],
            'batch_id' => ['required_if:mode,protocol', 'prohibited_unless:mode,protocol', 'integer', 'min:1'],
            'template_ids' => ['nullable', 'required_if:mode,category', 'required_without_all:category,batch_id', 'prohibited_if:mode,protocol', 'array', 'list', 'min:1', 'max:250'],
            'template_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'category' => $this->has('mode')
                ? ['required_if:mode,category', 'prohibited_if:mode,protocol', Rule::enum(ActivityCategory::class)]
                : ['nullable', 'required_without:template_ids', 'prohibits:template_ids', 'string', 'max:100'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'batch_id.required_if' => 'Selecciona un protocolo.',
            'category.required_if' => 'Selecciona una categoría.',
            'category.enum' => 'Selecciona una categoría del catálogo.',
            'overrides.*.starts_on.after_or_equal' => 'El inicio de la actividad debe ser desde hoy en adelante.',
            'overrides.*.due_on.after_or_equal' => 'La entrega de la actividad debe ser desde hoy en adelante.',
            'overrides.*.frequency.max' => 'La frecuencia admite hasta 150 caracteres.',
            'overrides.*.assignment_notes.max' => 'Las indicaciones admiten hasta 3000 caracteres.',
            'template_ids.required_if' => 'Marca al menos una actividad.',
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->sometimes('starts_on', 'required', fn () => $this->input('mode') === 'protocol');
        $validator->sometimes('due_on', 'prohibited', fn () => $this->input('mode') === 'protocol');
        parent::withValidator($validator);
    }
}
