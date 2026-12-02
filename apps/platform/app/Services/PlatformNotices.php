<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\PlatformPush;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

class PlatformNotices
{
    /** @return array{publicKey: ?string, subscribedDevices: list<string>} */
    public static function deviceSettings(User $user): array
    {
        return [
            'publicKey' => PlatformPush::configured() ? Config::string('webpush.vapid.public_key') : null,
            'subscribedDevices' => array_values($user->pushSubscriptions()->pluck('endpoint')
                ->map(fn (string $endpoint): string => hash('sha256', $endpoint))->all()),
        ];
    }

    public static function send(User $recipient, Notification $notification): void
    {
        $recipient->notify($notification);

        if (PlatformPush::configured() && $recipient->hasVerifiedEmail() && $recipient->pushSubscriptions()->exists()) {
            $recipient->notify((new PlatformPush)->afterCommit());
        }
    }

    public static function assistants(Notification $notification, ?int $except = null): void
    {
        User::query()->where('role', UserRole::Assistant->value)->whereNotNull('email_verified_at')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->eachById(fn (User $assistant) => self::send($assistant, $notification));
    }
}
