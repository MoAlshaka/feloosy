<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class FeloosyAlert extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly string $kind = 'general',
        public readonly array $payload = [],
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'kind' => $this->kind,
            'payload' => $this->payload,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
