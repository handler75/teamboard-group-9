<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InternalUpdate extends Notification
{
    use Queueable;

    /**
     * @param  array<string, int|string>  $data
     */
    public function __construct(
        private readonly string $title,
        private readonly string $message,
        private readonly string $url,
        private readonly array $data = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, int|string>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            ...$this->data,
        ];
    }
}
