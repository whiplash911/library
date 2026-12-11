<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompleteRegistrationNotification extends Notification
{
    /**
     * Create a new notification instance.
     */
    public function __construct(#[\SensitiveParameter] public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $expiresInHours = intdiv(config()->integer('auth.passwords.invitations.expire'), 60);

        return (new MailMessage)
            ->subject(__('Complete your :app registration', ['app' => config('app.name')]))
            ->line(__('The library has created an account for you. Complete your registration to choose your password and start using it.'))
            ->action(__('Complete registration'), $this->registrationUrl($notifiable))
            ->line(__('This link expires in :hours hours. If it has expired, ask the library to send you a new one.', ['hours' => $expiresInHours]));
    }

    /**
     * Build the link to the client page that completes the registration.
     */
    public function registrationUrl(User $notifiable): string
    {
        return config()->string('app.registration_url').'?'.http_build_query([
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
