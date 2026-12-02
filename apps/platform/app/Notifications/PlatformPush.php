<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PlatformPush extends Notification implements ShouldQueue
{
    use Queueable;

    public static function configured(): bool
    {
        return filled(config('webpush.vapid.public_key')) && filled(config('webpush.vapid.private_key'));
    }

    /** @return list<class-string<WebPushChannel>> */
    public function via(User $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function shouldSend(User $notifiable): bool
    {
        return self::configured() && in_array($notifiable->role, [UserRole::Assistant, UserRole::Professional], true) && $notifiable->hasVerifiedEmail();
    }

    public function toWebPush(User $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Amada Vida')
            ->data(['type' => 'platform-update', 'recipient' => $notifiable->id])
            ->body('Tienes una nueva notificación en la plataforma.');
    }
}
