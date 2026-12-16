<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentScheduleMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $event, private readonly string $schedule, private readonly ?string $previousSchedule = null, private readonly ?string $amountDue = null) {}

    /** @return list<string> */
    public function via(User|AnonymousNotifiable $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User|AnonymousNotifiable $notifiable): MailMessage
    {
        $title = match ($this->event) {
            AppointmentActivity::CREATED => 'Cita registrada, pendiente de pago',
            AppointmentActivity::RESCHEDULED => 'Cita reprogramada',
            AppointmentActivity::CANCELLED => 'Cita cancelada',
            AppointmentConfirmed::TYPE => 'Cita confirmada',
            default => 'Actualización de cita',
        };
        $message = (new MailMessage)
            ->subject($title.' · Amada Vida')
            ->greeting('Hola')
            ->line($title.'.');

        if ($this->previousSchedule !== null) {
            $message->line("Horario anterior: {$this->previousSchedule} (hora de Quito).");
        }

        if ($this->amountDue !== null && ($notifiable instanceof AnonymousNotifiable || $notifiable->role === UserRole::Applicant)) {
            $message->line("Valor a pagar: USD {$this->amountDue}.");
        }

        return $message->line("Horario de la cita: {$this->schedule} (hora de Quito).");
    }
}
