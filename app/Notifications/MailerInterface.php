<?php

declare(strict_types=1);

namespace App\Notifications;

interface MailerInterface
{
    public function isEnabled(): bool;

    public function send(string $to, string $subject, string $body, array $headers = []): bool;
}
