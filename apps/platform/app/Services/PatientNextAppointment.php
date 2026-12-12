<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;

class PatientNextAppointment
{
    /** @return array{id: int, startsAt: string, professional: string|null}|null */
    public static function find(int $patientId, ?int $professionalId = null): ?array
    {
        $appointment = Appointment::query()->where('client_id', $patientId)
            ->where('status', Appointment::CONFIRMED)->where('starts_at', '>=', now('UTC'))
            ->when($professionalId !== null, fn ($query) => $query->where('professional_id', $professionalId))
            ->orderBy('starts_at')->orderBy('id')->first();

        return $appointment === null ? null : [
            'id' => $appointment->id,
            'startsAt' => CarbonImmutable::parse($appointment->starts_at, 'UTC')
                ->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            'professional' => User::query()->whereKey($appointment->professional_id)->value('name'),
        ];
    }
}
