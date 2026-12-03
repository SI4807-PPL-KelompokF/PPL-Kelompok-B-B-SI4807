<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TelyujiActivityNotification extends Notification
{
    use Queueable;

    private string $category;
    private string $title;
    private string $message;
    private string $url;
    private string $tone;
    private array $meta;

    public function __construct(
        string $category,
        string $title,
        string $message,
        string $url,
        string $tone = 'info',
        array $meta = []
    ) {
        $this->category = $category;
        $this->title = $title;
        $this->message = $message;
        $this->url = $url;
        $this->tone = $tone;
        $this->meta = $meta;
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
        return [
            'category' => $this->category,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'tone' => $this->tone,
            'meta' => $this->meta,
        ];
    }
}
