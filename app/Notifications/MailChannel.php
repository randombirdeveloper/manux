<?php

declare(strict_types=1);

namespace App\Notifications;

class MailChannel
{
    public function sendRaw(string $to, string $subject, string $body): bool
    {
        // Simple PHP mail or smtp logger fallback
        $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: no-reply@forum.local\r\n";
        return mail($to, $subject, $body, $headers);
    }
}
