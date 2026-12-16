<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\CarePackage;
use App\Models\User;
use Carbon\CarbonImmutable;

class PatientNextAppointment
{
    /** @return array{id: int, startsAt: string, professional: string|null, status: string, packagePaid: bool|null}|null */
    public static function find(int $patientId, ?int $professionalId = null): ?array
    {
        return self::upcoming($patientId, $professionalId, confirmedOnly: true, limit: 1)[0] ?? null;
    }

    /** @return list<array{id: int, startsAt: string, professional: string|null, status: string, packagePaid: bool|null}> */
    public static function upcoming(int $patientId, ?int $professionalId = null, bool $confirmedOnly = false, ?int $limit = null): array
    {
        $appointments = Appointment::query()->where('client_id', $patientId)
            ->where('starts_at', '>=', now('UTC'))
            ->when($confirmedOnly, fn ($query) => $query->where('status', Appointment::CONFIRMED))
            ->when($professionalId !== null, fn ($query) => $query->where('professional_id', $professionalId))
            ->orderBy('starts_at')->orderBy('id')
            ->when($limit !== null, fn ($query) => $query->limit($limit))->get();
        $professionals = User::query()->whereKey($appointments->pluck('professional_id')->unique()->all())->get(['id', 'name'])->keyBy('id');

        $packages = CarePackage::query()->whereKey($appointments->pluck('care_package_id')->filter()->unique()->all())
            ->withSum('confirmedPayments as paid_cents', 'amount_cents')->get()->keyBy('id');

        return array_values($appointments->map(fn (Appointment $appointment): array => [
            'id' => $appointment->id,
            'startsAt' => CarbonImmutable::parse($appointment->starts_at, 'UTC')
                ->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
            'professional' => $professionals->get($appointment->professional_id)?->name,
            'status' => $appointment->status === Appointment::HELD && ! $appointment->hasActivePaymentWindow()
                ? 'expired'
                : $appointment->status,
            'packagePaid' => $appointment->care_package_id === null ? null : $packages->get($appointment->care_package_id)?->isPaidInFull(),
        ])->all());
    }
}
