<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificación en español con enlace temporal de recuperación de contraseña.
 */
final class PasswordResetNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $token,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $email = $notifiable instanceof User ? $notifiable->email : '';
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $email,
        ]);

        return (new MailMessage)
            ->subject('Recuperación de contraseña · Gestor PMBOK')
            ->greeting('Hola,')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
            ->action('Restablecer contraseña', $resetUrl)
            ->line('Este enlace es válido por 60 minutos y solo puede utilizarse una vez.')
            ->line('Si no realizaste esta solicitud, puedes ignorar este mensaje.');
    }
}
