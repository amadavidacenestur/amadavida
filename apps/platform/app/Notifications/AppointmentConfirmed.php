<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class AppointmentConfirmed extends Notification
{
    public const string TYPE = 'appointment-confirmed';

    public function __construct(public readonly int $appointmentId) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    /** @return array{appointment_id: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['appointment_id' => $this->appointmentId];
    }
}
