<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\CarePackage;
use App\Notifications\AppointmentActivity;
use App\Notifications\CarePackagePaymentReminder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class CarePackageValidity
{
    public function process(): void
    {
        $now = CarbonImmutable::now('UTC');

        CarePackage::query()->whereNull('expired_at')->where('expires_at', '<=', $now->addDays(15))
            ->eachById(fn (CarePackage $candidate) => DB::transaction(
                fn () => $this->processPackage($candidate->id, $now),
                3,
            ));
    }

    private function processPackage(int $id, CarbonImmutable $now): void
    {
        $package = CarePackage::query()->lockForUpdate()->find($id);
        if ($package === null || $package->expires_at === null || $package->expired_at !== null) {
            return;
        }

        if ($package->expires_at->lte($now)) {
            $this->expire($package, $package->expires_at, $now);

            return;
        }

        $daysRemaining = (int) ceil($now->diffInDays($package->expires_at));
        $reminders = $package->expiry_reminders ?? [];
        $paid = $package->payments()->whereNull('cancelled_at')->whereNotNull('confirmed_at')->sum('amount_cents');
        $patient = $package->clinicalRecord?->patient;
        if (! in_array($daysRemaining, [15, 5, 2], true)
            || in_array($daysRemaining, $reminders, true)
            || $paid >= $package->payableLimitCents() || $patient === null) {
            return;
        }

        $package->forceFill(['expiry_reminders' => [...$reminders, $daysRemaining]])->save();
        $notice = (new CarePackagePaymentReminder($daysRemaining))->afterCommit();
        $patient->notifyNow($notice, ['database']);
        PlatformNotices::send($patient, $notice);
    }

    private function expire(CarePackage $package, CarbonImmutable $expiresAt, CarbonImmutable $now): void
    {
        $appointments = $package->coveredAppointments()
            ->whereNull('attendance')->where('starts_at', '>=', $expiresAt)
            ->orderBy('id')->lockForUpdate()->get();

        foreach ($appointments as $appointment) {
            DB::table('appointment_changes')->insert([
                'appointment_id' => $appointment->id,
                'actor_name' => 'Sistema',
                'action' => 'cancel',
                'previous_start' => $appointment->starts_at,
                'previous_end' => $appointment->ends_at,
                'reason' => Crypt::encryptString('El paquete de sesiones venció.'),
                'created_at' => $now,
            ]);
            $appointment->update(['status' => Appointment::CANCELLED]);
            PlatformNotices::appointment($appointment, AppointmentActivity::CANCELLED);
        }

        $package->forceFill([
            'expired_at' => $now,
            'expired_sessions' => max(0, $package->session_count - $package->completedAppointments()->count()),
        ])->save();
    }
}
