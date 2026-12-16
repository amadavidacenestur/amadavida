<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use App\Services\AppointmentAvailability;
use App\Services\TherapeuticActivityUploads;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreActivityAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $professional = $this->user();
        $patient = $this->route('patient');

        abort_unless($professional?->role === UserRole::Professional, 403);
        abort_unless($patient instanceof User && $patient->role === UserRole::Applicant
            && $patient->assigned_professional_id === $professional->id, 404);

        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            ...TherapeuticActivityUploads::RULES,
            ...self::scheduleRules(),
            'template_id' => ['nullable', 'integer', 'min:1'],
            'save_template' => ['sometimes', 'boolean'],
            'title' => [Rule::excludeIf($this->filled('template_id')), ...TherapeuticActivityTemplate::CONTENT_RULES['title']],
            'instructions' => [Rule::excludeIf($this->filled('template_id')), ...TherapeuticActivityTemplate::CONTENT_RULES['instructions']],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            ...TherapeuticActivityTemplate::CONTENT_MESSAGES,
            'starts_on.required' => 'Selecciona la fecha de inicio del protocolo.',
            'starts_on.date_format' => 'Selecciona una fecha de inicio válida.',
            'starts_on.after_or_equal' => 'Selecciona una fecha de inicio desde hoy en adelante.',
            'due_on.date_format' => 'Selecciona una fecha de entrega válida.',
            'due_on.after_or_equal' => 'La entrega debe ser el día de inicio o posterior.',
            'frequency.max' => 'La frecuencia admite hasta 150 caracteres.',
            'assignment_notes.max' => 'Las indicaciones admiten hasta 3000 caracteres.',
        ];
    }

    /** @return array<string, list<string>> */
    public static function scheduleRules(): array
    {
        $today = CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString();

        return [
            'starts_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$today],
            'frequency' => ['nullable', 'string', 'max:150'],
            'assignment_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    protected function withValidator(Validator $validator): void
    {
        $validator->sometimes('due_on', 'after_or_equal:starts_on', fn () => $this->filled('starts_on'));
    }
}
