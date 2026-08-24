<?php

declare(strict_types=1);

namespace App\Notifications;

class MailChannel
{
    public function send(int|string $userId, Notification $notification): bool
    {
        $mailData = $notification->toMail((object)['id' => $userId]);
        $subject = $mailData['subject'] ?? $notification->getTitle();
        $body = $mailData['body'] ?? $notification->getMessage();
        $to = "user{$userId}@forum.local";
        return $this->sendRaw($to, $subject, $body);
    }

    public function sendRaw(string $to, string $subject, string $body): bool
    {
        $headers = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: no-reply@forum.local\r\n";
        return mail($to, $subject, $body, $headers);
    }

}

