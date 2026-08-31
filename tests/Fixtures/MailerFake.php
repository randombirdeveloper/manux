<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Notifications\MailerInterface;

final class MailerFake implements MailerInterface
{
    public array $messages = [];

    public function isEnabled(): bool
    {
        return true;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $this->messages[] = compact('to', 'subject', 'body', 'headers');
        return true;
    }
}
