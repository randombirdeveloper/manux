<?php

declare(strict_types=1);

namespace App\Notifications\Drivers;

use App\Notifications\MailerInterface;

class NativeMailer implements MailerInterface
{
    public function send(string $to, string $subject, string $body, array $headers = []): bool
    {
        $headerString = implode("\r\n", $headers);
        return @mail($to, $subject, $body, $headerString);
    }
}
