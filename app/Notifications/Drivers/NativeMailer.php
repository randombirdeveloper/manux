<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;

final class NativeMailer implements MailerInterface
{
    public function isEnabled(): bool
    {
        if (!function_exists('mail')) {
            return false;
        }
        if (PHP_OS_FAMILY !== 'Windows') {
            $sendmailPath = ini_get('sendmail_path');
            if ($sendmailPath === false || $sendmailPath === '') {
                return false;
            }
            $binary = explode(' ', trim($sendmailPath))[0];
            if ($binary !== '' && !file_exists($binary)) {
                return false;
            }
        }
        return true;
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }
        $headerString = implode("\r\n", $headers);
        return @mail($to, $subject, $body, $headerString);
    }
}
