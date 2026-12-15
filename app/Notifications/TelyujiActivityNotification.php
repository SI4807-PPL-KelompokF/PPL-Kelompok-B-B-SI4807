<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TelyujiActivityNotification extends Notification
{
    use Queueable;

    /** @var array<string, mixed> */
    private array $payload;

    /**
     * @param  array{category: string, title: string, message: string, url: string, tone?: string, meta?: array}  $payload
     */
    public function __construct(array $payload)
    {
        $this->payload = [
            'category' => (string) ($payload['category'] ?? 'info'),
            'title' => (string) ($payload['title'] ?? ''),
            'message' => (string) ($payload['message'] ?? ''),
            'url' => (string) ($payload['url'] ?? '/home'),
            'tone' => (string) ($payload['tone'] ?? 'info'),
            'meta' => is_array($payload['meta'] ?? null) ? $payload['meta'] : [],
        ];
    }

    /**
     * Saluran pengiriman notifikasi dalam aplikasi (tabel notifications Laravel).
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function via($notifiable): array
    {
        return ['database'];
    }

    /**
     * Struktur payload JSON yang disimpan ke kolom `data`.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable): array
    {
        return $this->payload;
    }
}
