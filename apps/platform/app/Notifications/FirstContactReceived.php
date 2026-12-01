<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class FirstContactReceived extends Notification
{
    public const string TYPE = 'first-contact-received';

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
