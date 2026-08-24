<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Logging\Logger;
use App\Notifications\MailerInterface;

class LogMailer implements MailerInterface
{
    private Logger $logger;

    public function __construct(?Logger $logger = null)
    {
        $this->logger = $logger ?? new Logger();
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $this->logger->info("Mail sent to {$to}: {$subject}");
        return true;
    }
}
