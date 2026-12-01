<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $baseUrl = rtrim((string) env('FRONTEND_URL', config('app.url')), '/');
        $resetUrl = $baseUrl.'/reset-password?token='.urlencode($this->token)
            .'&email='.urlencode((string) $notifiable->email);

        return (new MailMessage)
            ->subject('Reset your MCLASS password')
            ->line('You requested a password reset for your MCLASS account.')
            ->action('Reset Password', $resetUrl)
            ->line('This password reset link expires in 60 minutes.')
            ->line('If you did not request this, no action is required.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
