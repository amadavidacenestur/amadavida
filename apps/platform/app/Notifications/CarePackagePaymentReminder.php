<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CarePackagePaymentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public const string TYPE = 'care-package-payment-reminder';

    public function __construct(private readonly int $days) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function databaseType(User $notifiable): string
    {
        return self::TYPE;
    }

    /** @return array{days: int} */
    public function toDatabase(User $notifiable): array
    {
        return ['days' => $this->days];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pago de paquete pendiente · Amada Vida')
            ->line("Quedan {$this->days} días para que venza tu paquete. Tienes un pago pendiente.")
            ->action('Ver pagos y saldos', route('patientBilling.own'));
    }
}
