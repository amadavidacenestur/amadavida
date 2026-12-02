<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class IntakeReferred extends Notification
{
    public const string TYPE = 'intake-referred';

    public function __construct(public readonly int $intakeRequestId) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    /** @return array{intake_request_id: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['intake_request_id' => $this->intakeRequestId];
    }
}
