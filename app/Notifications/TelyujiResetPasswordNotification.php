<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TelyujiResetPasswordNotification extends Notification
{
    use Queueable;

    /**
     * Token atur ulang kata sandi.
     *
     * @var string
     */
    public string $token;

    /**
     * Create a new notification instance.
     *
     * @param  string  $token
     * @return void
     */
    public function __construct(string $token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    /**
     * Build the mail representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable): MailMessage
    {
        $resetUrl = $this->resetUrl($notifiable);
        $brokerName = config('auth.defaults.passwords', 'users');
        $expireMinutes = (int) config("auth.passwords.{$brokerName}.expire", 60);
        $displayName = method_exists($notifiable, 'displayName')
            ? $notifiable->displayName()
            : ($notifiable->name ?? 'Pengguna Telyuji');

        return (new MailMessage)
            ->subject('Atur Ulang Kata Sandi Akun Telyuji')
            ->view('emails.reset-password', [
                'user' => $notifiable,
                'displayName' => $displayName,
                'resetUrl' => $resetUrl,
                'expireMinutes' => $expireMinutes,
            ]);
    }

    /**
     * Bangun URL halaman pembaruan kata sandi beserta token & email.
     *
     * @param  mixed  $notifiable
     * @return string
     */
    protected function resetUrl($notifiable): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
