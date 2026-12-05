<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class ConsentSubmitted extends Notification
{
    public const string TYPE = 'consent-submitted';

    public function __construct(private readonly int $consentId) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    /** @return array{consent_id: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['consent_id' => $this->consentId];
    }
}
