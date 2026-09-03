<?php

declare(strict_types=1);

namespace App\Application\Admin\Mail;

use App\Core\Config;
use App\Notifications\MailerInterface;

final class MailTestService
{
    public function __construct(
        private readonly MailerInterface $mailer
    ) {}

    public function getMailConfig(): array
    {
        return [
            'driver' => (string)Config::get('mail.driver', $_ENV['MAIL_DRIVER'] ?? 'disabled'),
            'host' => (string)Config::get('mail.smtp.host', $_ENV['MAIL_HOST'] ?? ''),
            'port' => (int)Config::get('mail.smtp.port', $_ENV['MAIL_PORT'] ?? 0),
            'encryption' => (string)Config::get('mail.smtp.encryption', $_ENV['MAIL_ENCRYPTION'] ?? ''),
            'from_address' => (string)Config::get('mail.smtp.from_address', $_ENV['MAIL_FROM_ADDRESS'] ?? ''),
        ];
    }

    public function sendTest(string $recipient, string $subject, string $messageBody): bool
    {
        if (!$this->mailer->isEnabled() || $recipient === '') {
            return false;
        }

        try {
            return $this->mailer->send($recipient, $subject, $messageBody);
        } catch (\Throwable) {
            return false;
        }
    }
}
