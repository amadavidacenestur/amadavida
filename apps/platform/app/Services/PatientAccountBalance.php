<?php

namespace App\Services;

use App\Models\Appointment;
use Carbon\CarbonImmutable;

class PatientAccountBalance
{
    /** @return array{total: string, sessions: list<array{id: int, date: string, amount: string}>} */
    public static function forPatient(int $patientId): array
    {
        $sessions = Appointment::query()->where('client_id', $patientId)->outstandingSessionBalance()
            ->orderBy('starts_at')->orderBy('id')
            ->get(['id', 'starts_at', 'session_price_usd'])
            ->map(fn (Appointment $appointment): array => [
                'id' => $appointment->id,
                'date' => CarbonImmutable::parse($appointment->starts_at, 'UTC')
                    ->setTimezone(AppointmentAvailability::TIMEZONE)->format(AppointmentAvailability::LOCAL_FORMAT),
                'amount' => (string) $appointment->session_price_usd,
            ]);

        $cents = $sessions->sum(fn (array $session): int => (int) str_replace('.', '', $session['amount']));

        return ['total' => number_format($cents / 100, 2, '.', ''), 'sessions' => array_values($sessions->all())];
    }
}
