<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ConsentSubmissionMail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $consentId) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Consentimiento firmado recibido · Amada Vida')
            ->line('Se ha entregado un consentimiento informado firmado.')
            ->line('Ingresa a la plataforma para consultar el documento.')
            ->action('Ver consentimiento', route('consents.show', ['consent' => $this->consentId]));
    }
}
