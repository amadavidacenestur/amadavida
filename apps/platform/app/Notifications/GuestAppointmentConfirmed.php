<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GuestAppointmentConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $date, private readonly string $time) {}

    /** @return list<string> */
    public function via(AnonymousNotifiable $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(AnonymousNotifiable $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tu cita en Amada Vida está confirmada')
            ->greeting('Hola')
            ->line('Hemos confirmado tu cita en Amada Vida.')
            ->line("Te esperamos el {$this->date} a las {$this->time} (hora de Quito).")
            ->line('Si necesitas coordinar algún cambio, comunícate con el equipo de Amada Vida.');
    }
}
