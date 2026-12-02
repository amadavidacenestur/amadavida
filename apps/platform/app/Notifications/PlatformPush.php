<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class PlatformPush extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $test = false) {}

    public static function configured(): bool
    {
        $subject = config('webpush.vapid.subject') ?: config('app.url');

        return is_string($subject)
            && (str_starts_with($subject, 'mailto:')
                ? filter_var(substr($subject, 7), FILTER_VALIDATE_EMAIL) !== false
                : str_starts_with($subject, 'https://') && filter_var($subject, FILTER_VALIDATE_URL) !== false)
            && filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'));
    }

    /** @return list<class-string<WebPushChannel>> */
    public function via(User $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function shouldSend(User $notifiable): bool
    {
        return self::configured() && $notifiable->hasVerifiedEmail();
    }

    public function toWebPush(User $notifiable): WebPushMessage
    {
        return (new WebPushMessage)
            ->title('Amada Vida')
            ->data(['type' => 'platform-update', 'recipient' => $notifiable->id, ...($this->test ? ['test' => true] : [])])
            ->body('Tienes una nueva notificación en la plataforma.');
    }
}
