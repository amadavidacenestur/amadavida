<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class AccountInvitation extends Notification
{
    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $url = URL::temporarySignedRoute('account-invitation.show', now()->addDay(), [
            'user' => $notifiable,
            'email_hash' => hash('sha256', $notifiable->email),
        ]);

        return (new MailMessage)
            ->subject('Bienvenida a Amada Vida')
            ->greeting("Hola, {$notifiable->name}")
            ->line('Hemos creado tu cuenta en Amada Vida. Elige tu contraseña para activarla y confirmar tu correo electrónico en el mismo paso.')
            ->action('Activar mi cuenta', $url)
            ->line('El enlace caduca en 24 horas y se puede usar una sola vez.');
    }
}
