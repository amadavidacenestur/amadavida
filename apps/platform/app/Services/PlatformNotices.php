<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentActivity;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\AppointmentScheduleMail;
use App\Notifications\GuestAppointmentConfirmed;
use App\Notifications\PlatformPush;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Notification as Notifications;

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

    public static function appointment(Appointment $appointment, string $event, ?CarbonImmutable $previous = null): void
    {
        $notice = $event === AppointmentConfirmed::TYPE
            ? new AppointmentConfirmed($appointment->id)
            : new AppointmentActivity($event, $appointment->id);
        $start = CarbonImmutable::parse($appointment->starts_at, 'UTC')->setTimezone(AppointmentAvailability::TIMEZONE);
        $start->locale('es');
        $previous = $previous?->setTimezone(AppointmentAvailability::TIMEZONE);
        $previous?->locale('es');
        $price = $appointment->session_price_usd ?? $appointment->interview_price_usd;
        $mail = (new AppointmentScheduleMail(
            $event,
            $start->isoFormat('dddd D [de] MMMM [de] YYYY [a las] HH:mm'),
            $previous?->isoFormat('dddd D [de] MMMM [de] YYYY [a las] HH:mm'),
            $event === AppointmentActivity::CREATED && $price !== null ? number_format((float) $price, 2, '.', '') : null,
        ))->afterCommit();

        User::query()
            ->where(fn ($recipients) => $recipients
                ->where(fn ($assistants) => $assistants->where('role', UserRole::Assistant->value)->whereNotNull('email_verified_at'))
                ->orWhereKey($appointment->professional_id)
                ->when($appointment->client_id !== null, fn ($accounts) => $accounts->orWhereKey($appointment->client_id)))
            ->eachById(function (User $recipient) use ($notice, $mail): void {
                self::send($recipient, $notice);
                $recipient->notify($mail);
            });

        $intake = $appointment->client_id === null ? $appointment->intakeRequest()->first() : null;
        if ($intake !== null) {
            Notifications::route('mail', $intake->email)->notify($event === AppointmentConfirmed::TYPE
                ? (new GuestAppointmentConfirmed($start->isoFormat('dddd D [de] MMMM [de] YYYY'), $start->format('H:i')))->afterCommit()
                : $mail);
        }
    }

    public static function assistants(Notification $notification, ?int $except = null): void
    {
        User::query()->where('role', UserRole::Assistant->value)->whereNotNull('email_verified_at')
            ->when($except !== null, fn ($query) => $query->whereKeyNot($except))
            ->eachById(fn (User $assistant) => self::send($assistant, $notification));
    }
}
