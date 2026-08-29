<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;

final class NativeMailer implements MailerInterface
{
    public function isEnabled(): bool
    {
        return function_exists('mail');
    }

    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $headerString = implode("\r\n", $headers);
        return @mail($to, $subject, $body, $headerString);
    }
}
