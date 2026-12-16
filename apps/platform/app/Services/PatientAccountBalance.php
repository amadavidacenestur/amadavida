<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\CarePackage;
use App\Models\CarePackagePayment;
use Carbon\CarbonImmutable;

class PatientAccountBalance
{
    /** @return array{total: string, sessions: list<array{id: int, date: string, amount: string}>, packages: list<array<string, mixed>>} */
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

        $packages = CarePackage::query()
            ->whereHas('clinicalRecord', fn ($query) => $query->where('patient_id', $patientId))
            ->with('payments')->withCount(['coveredAppointments', 'completedAppointments'])->latest('id')->get()->map(function (CarePackage $package) use (&$cents): array {
                $payments = $package->payments->whereNull('cancelled_at');
                $paid = (int) $payments->whereNotNull('confirmed_at')->sum('amount_cents');
                $pending = (int) $payments->whereNull('confirmed_at')->sum('amount_cents');
                $earned = $package->earnedCents($package->completed_appointments_count);
                $remaining = max(0, $earned - $paid);
                $paymentLimit = $package->payableLimitCents($package->completed_appointments_count);
                $cents += $remaining;

                return [
                    'id' => $package->id,
                    'sessions' => $package->session_count,
                    'reservedSessions' => $package->covered_appointments_count,
                    'price' => self::decimal($package->price_cents),
                    'earned' => self::decimal($earned),
                    'completedSessions' => $package->completed_appointments_count,
                    'credit' => self::decimal($package->hasExpired() ? 0 : max(0, $paid - $earned)),
                    'discountConfirmed' => $package->discount_confirmed,
                    'individualRate' => $package->individual_rate_cents === null ? null : self::decimal($package->individual_rate_cents),
                    'paid' => self::decimal($paid),
                    'remaining' => self::decimal($remaining),
                    'available' => self::decimal(max(0, $paymentLimit - $paid - $pending)),
                    'paypalEnabled' => PayPalApi::configured(),
                    'payments' => $payments->values()->map(fn (CarePackagePayment $payment): array => [
                        'id' => $payment->id,
                        'amount' => self::decimal($payment->amount_cents),
                        'confirmed' => $payment->confirmed_at !== null,
                        'hasReceipt' => filled($payment->receipt_path),
                        'isPdf' => str_ends_with($payment->receipt_path ?? '', '.pdf'),
                        'method' => $payment->method,
                        'processing' => $payment->processing_at !== null,
                        'bank' => $payment->bank,
                        'voucher' => $payment->voucher,
                        'date' => $payment->paid_on,
                    ])->all(),
                ];
            });

        return ['total' => self::decimal($cents), 'sessions' => array_values($sessions->all()), 'packages' => array_values($packages->all())];
    }

    private static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
