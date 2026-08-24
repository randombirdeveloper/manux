<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Core\Config;
use App\Notifications\Drivers\LogMailer;
use App\Notifications\Drivers\NativeMailer;

class MailChannel
{
    private MailerInterface $mailer;

    public function __construct(?MailerInterface $mailer = null)
    {
        if ($mailer !== null) {
            $this->mailer = $mailer;
        } else {
            $driver = Config::get('mail.driver', 'log');
            $this->mailer = $driver === 'native' ? new NativeMailer() : new LogMailer();
        }
    }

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
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: no-reply@forum.local',
        ];
        return $this->mailer->send($to, $subject, $body, $headers);
    }
}

