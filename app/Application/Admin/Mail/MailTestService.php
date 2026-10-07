<?php

declare(strict_types=1);

namespace App\Application\Admin\Mail;

use App\Core\Config;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Notifications\MailerInterface;
use Throwable;

final class MailTestService
{
    public function __construct(
        private readonly MailerInterface $mailer,
        private readonly ?TemplatedMailSenderInterface $templatedMailSender = null
    ) {
    }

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
            $sender = $this->templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);

            if ($sender !== null) {
                return $sender->send('mail_test', $recipient, [
                    'subject' => $subject,
                    'message' => $messageBody,
                    'test_time' => date('Y-m-d H:i:s'),
                    'recipient' => $recipient,
                    'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
                ], function_exists('current_locale') ? current_locale() : 'tr');
            }

            return $this->mailer->send($recipient, $subject, $messageBody);
        } catch (Throwable) {
            return false;
        }
    }
}
