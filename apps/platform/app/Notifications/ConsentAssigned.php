<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class ConsentAssigned extends Notification
{
    public const string TYPE = 'consent-assigned';

    public const string REVIEWED = 'consent-reviewed';

    public function __construct(private readonly int $consentId, private readonly bool $reviewed = false) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return $this->reviewed ? self::REVIEWED : self::TYPE;
    }

    /** @return array{consent_id: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['consent_id' => $this->consentId];
    }
}
