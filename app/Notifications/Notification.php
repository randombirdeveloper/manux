<?php

declare(strict_types=1);

namespace App\Notifications;

abstract class Notification
{
    abstract public function via(object $notifiable): array;
    abstract public function toMail(object $notifiable): array;
    abstract public function toDatabase(object $notifiable): array;
    abstract public function toBroadcast(object $notifiable): array;

    public function getTitle(): string
    {
        return 'Notification';
    }

    public function getMessage(): string
    {
        return '';
    }

    public function getData(): array
    {
        return [];
    }
}

