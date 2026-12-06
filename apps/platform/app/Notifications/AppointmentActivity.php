<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class AppointmentActivity extends Notification
{
    public const string CANCELLED = 'appointment-cancelled';

    public const string RESCHEDULED = 'appointment-rescheduled';

    public const string CREATED = 'appointment-created';

    public const string TRANSFER_RECEIVED = 'appointment-transfer-received';

    public const string CLIENT_REFERRED = 'client-referred';

    public function __construct(private readonly string $activity, private readonly int $recordId) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return $this->activity;
    }

    /** @return array{record_id: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['record_id' => $this->recordId];
    }
}
