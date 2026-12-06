<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentConfirmed;
use App\Services\PlatformNotices;

class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        PlatformNotices::appointment($appointment, $appointment->status === Appointment::CONFIRMED
            ? AppointmentConfirmed::TYPE
            : AppointmentActivity::CREATED);
    }

    public function updated(Appointment $appointment): void
    {
        if ($appointment->wasChanged('status') && $appointment->status === Appointment::CONFIRMED) {
            PlatformNotices::appointment($appointment, AppointmentConfirmed::TYPE);
        }
    }
}
