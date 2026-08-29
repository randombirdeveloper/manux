<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;

final class DisabledMailer implements MailerInterface
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        return false;
    }
}
