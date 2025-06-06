<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    protected $token;

    public function __construct($token)
    {
        $this->token = $token;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $resetUrl = config('app.url') . '/recover?token=' . $this->token . '&email=' . urlencode($notifiable->getEmailForPasswordReset());

        return (new MailMessage)
            ->subject('Відновлення паролю')
            ->line('Ви отримали цей лист, оскільки ми отримали запит на відновлення паролю для вашого облікового запису.')
            ->action('Скинути пароль', $resetUrl)
            ->line('Якщо ви не надсилали запит на відновлення паролю, ніяких дій не потрібно.');
    }
}
