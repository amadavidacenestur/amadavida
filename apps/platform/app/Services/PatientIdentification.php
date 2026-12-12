<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

class PatientIdentification
{
    public const array FIELDS = [
        'identity_number' => 'Cédula de identidad',
        'birth_date' => 'Fecha de nacimiento',
        'sex' => 'Sexo',
        'gender' => 'Género',
        'origin' => 'Procedencia',
        'residence' => 'Residencia',
        'education' => 'Instrucción',
        'occupation' => 'Profesión u ocupación',
    ];

    public const array OPTIONS = [
        'sex' => ['Masculino', 'Femenino'],
        'gender' => ['Mujer', 'Hombre', 'Mujer trans', 'Hombre trans', 'No binario', 'Otra identidad', 'Prefiero no responder'],
        'education' => ['Sin instrucción formal', 'Alfabetización', 'Educación inicial', 'Primaria', 'Educación general básica', 'Secundaria', 'Bachillerato', 'Posbachillerato no superior', 'Superior técnica o tecnológica', 'Superior universitaria', 'Posgrado'],
    ];

    /** @return array<string, mixed> */
    public static function rules(User $user): array
    {
        $rules = ['identification' => ['required', 'array:'.implode(',', array_keys(self::FIELDS))]];
        foreach (self::FIELDS as $key => $label) {
            $rules['identification.'.$key] = match ($key) {
                'identity_number' => ['required', 'string', 'regex:/\A[0-9]{10}\z/', Rule::unique('users', 'identity_number')->ignore($user->id)],
                'birth_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::now(AppointmentAvailability::TIMEZONE)->toDateString()],
                default => isset(self::OPTIONS[$key]) ? ['nullable', Rule::in(self::OPTIONS[$key])] : ['nullable', 'string', 'max:255'],
            };
        }

        return $rules;
    }

    public const array MESSAGES = [
        'identification.identity_number.required' => 'Ingresa tu cédula de identidad.',
        'identification.identity_number.regex' => 'La cédula debe contener exactamente 10 dígitos.',
        'identification.identity_number.unique' => 'Esta cédula ya está registrada.',
    ];

    /** @return array<string, string|null> */
    public static function values(User $user): array
    {
        return ['identity_number' => $user->identity_number, ...($user->patient_identification ?? [])];
    }

    /** @param array<string, string|null> $data
     * @return array<string, mixed>
     */
    public static function attributes(array $data): array
    {
        $identity = $data['identity_number'];
        unset($data['identity_number']);

        return ['identity_number' => $identity, 'patient_identification' => $data];
    }
}
