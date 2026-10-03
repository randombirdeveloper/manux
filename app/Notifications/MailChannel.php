<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;

final class MailChannel
{
    private readonly MailerInterface $mailer;
    private readonly ?TemplatedMailSenderInterface $templatedMailSender;

    public function __construct(
        ?MailerInterface $mailer = null,
        ?TemplatedMailSenderInterface $templatedMailSender = null
    ) {
        $this->mailer = $mailer ?? (function_exists('app') && app()->has(MailerInterface::class) ? app(MailerInterface::class) : new \App\Notifications\Drivers\DisabledMailer());
        $this->templatedMailSender = $templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);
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
        $actionUrl = (string)($mailData['action_url'] ?? $mailData['url'] ?? '');

        if ($this->templatedMailSender !== null) {
            return $this->templatedMailSender->send('notification', $recipient, [
                'title' => $subject,
                'message' => $body,
                'action_url' => $actionUrl,
                'app_name' => defined('APP_NAME') ? APP_NAME : 'Forum',
            ], function_exists('current_locale') ? current_locale() : 'tr');
        }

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
