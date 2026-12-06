<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConsentAssignmentMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $consentId, private readonly bool $reviewed = false) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        if ($this->reviewed) {
            return (new MailMessage)
                ->subject('Consentimiento revisado · Amada Vida')
                ->line('Tu profesional revisó el consentimiento entregado.')
                ->action('Ver consentimiento', route('consents.show', ['consent' => $this->consentId]));
        }

        return (new MailMessage)
            ->subject('Tienes un consentimiento por entregar · Amada Vida')
            ->line('Tu profesional te ha asignado un formulario de consentimiento informado.')
            ->line('Ingresa a la plataforma para descargarlo y entregar el PDF firmado.')
            ->action('Ver consentimiento', route('consents.show', ['consent' => $this->consentId]));
    }
}
