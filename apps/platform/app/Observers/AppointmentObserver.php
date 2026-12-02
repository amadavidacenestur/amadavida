<?php

namespace App\Observers;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\GuestAppointmentConfirmed;
use App\Services\AppointmentAvailability;
use App\Services\PlatformNotices;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        if ($appointment->status === Appointment::CONFIRMED) {
            $this->notifyConfirmation($appointment, $appointment->created_by);

            return;
        }

        $notice = new AppointmentActivity(AppointmentActivity::CREATED, $appointment->id);
        PlatformNotices::assistants($notice, $appointment->created_by);
        if ($appointment->professional_id !== $appointment->created_by) {
            $professional = User::query()->where('role', UserRole::Professional->value)->find($appointment->professional_id);
            if ($professional !== null) {
                PlatformNotices::send($professional, $notice);
            }
        }
    }

    public function updated(Appointment $appointment): void
    {
        if ($appointment->wasChanged('status')) {
            $this->notifyConfirmation($appointment, $appointment->payment_verified_by);
        }
    }

    private function notifyConfirmation(Appointment $appointment, ?int $actor): void
    {
        if ($appointment->status !== Appointment::CONFIRMED) {
            return;
        }

        PlatformNotices::assistants(new AppointmentConfirmed($appointment->id), $actor);

        $professional = User::query()->where('role', UserRole::Professional->value)->find($appointment->professional_id);
        if ($professional !== null) {
            PlatformNotices::send($professional, new AppointmentConfirmed($appointment->id));
        }

        $intake = $appointment->client_id === null ? $appointment->intakeRequest()->first() : null;
        if ($intake !== null) {
            $start = CarbonImmutable::parse($appointment->starts_at, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE);
            $start->locale('es');
            Notification::route('mail', $intake->email)->notify(
                (new GuestAppointmentConfirmed($start->isoFormat('dddd D [de] MMMM [de] YYYY'), $start->format('H:i')))->afterCommit(),
            );
        }
    }
}
