<?php

declare(strict_types=1);

namespace App\Notifications;

final class MailChannel
{
    private readonly MailerInterface $mailer;

    public function __construct(?MailerInterface $mailer = null)
    {
        $this->mailer = $mailer ?? (function_exists('app') && app()->has(MailerInterface::class) ? app(MailerInterface::class) : new \App\Notifications\Drivers\DisabledMailer());
    }

    public function send(int|string|object $notifiable, Notification $notification): bool
    {
        $recipient = $this->recipient($notifiable);
        if ($recipient === null) {
            return false;
        }

        $mailData = $notification->toMail(is_object($notifiable) ? $notifiable : (object)['id' => $notifiable]);
        $subject = (string)($mailData['subject'] ?? $notification->getTitle());
        $body = (string)($mailData['body'] ?? $notification->getMessage());

        return $this->sendRaw($recipient, $subject, $body);
    }

    public function sendRaw(string $to, string $subject, string $body): bool
    {
        return $this->mailer->send($to, $subject, $body);
    }

    private function recipient(int|string|object $notifiable): ?string
    {
        $candidate = is_object($notifiable) && property_exists($notifiable, 'email')
            ? $notifiable->email
            : $notifiable;
        if (!is_string($candidate) || filter_var($candidate, FILTER_VALIDATE_EMAIL) === false) {
            return null;
        }

        return $candidate;
    }
}
