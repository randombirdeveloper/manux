<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

final class MailTransportFake implements TransportInterface
{
    public array $messages = [];

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $this->messages[] = $message;
        return null;
    }

    public function __toString(): string
    {
        return 'test-mail-transport';
    }
}
