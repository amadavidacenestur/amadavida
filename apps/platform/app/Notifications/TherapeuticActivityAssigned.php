<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class TherapeuticActivityAssigned extends Notification
{
    public const string TYPE = 'therapeutic-activity-assigned';

    public function __construct(public readonly int $activityId, private readonly int $count = 1) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    /** @return array{activity_id: int, count?: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['activity_id' => $this->activityId, ...($this->count > 1 ? ['count' => $this->count] : [])];
    }
}
