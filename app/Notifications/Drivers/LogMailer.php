<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Logging\Logger;
use App\Notifications\MailerInterface;

final class LogMailer implements MailerInterface
{
    private Logger $logger;

    public function __construct(?Logger $logger = null)
    {
        $this->logger = $logger ?? new Logger();
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $this->logger->info(__('messages.mail_logged_delivery', ['recipient' => $to, 'subject' => $subject]));
        return true;
    }
}
