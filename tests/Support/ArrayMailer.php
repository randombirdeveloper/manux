<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Notifications\MailerInterface;

final class ArrayMailer implements MailerInterface
{
    public array $sent = [];
    public bool $enabled = true;

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        if (!$this->enabled) {
            return false;
        }

        $this->sent[] = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
            'headers' => $headers,
        ];

        return true;
    }

    public function reset(): void
    {
        $this->sent = [];
    }
}
