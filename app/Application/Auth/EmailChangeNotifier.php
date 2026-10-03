<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Notifications\MailerInterface;

final class EmailChangeNotifier
{
    public function __construct(
        private readonly ?MailerInterface $mailer = null,
        private readonly ?Translator $translator = null,
        private readonly ?TemplatedMailSenderInterface $templatedMailSender = null
    ) {
    }

    public function sendConfirmationEmail(User $user, string $newEmail, string $token, string $locale): bool
    {
        $appName = defined('APP_NAME') ? APP_NAME : 'Forum';
        $baseUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        if ($baseUrl === '' && function_exists('url')) {
            $baseUrl = url('');
        }

        $confirmUrl = function_exists('route')
            ? route('user.email_change.confirm', ['token' => $token])
            : $baseUrl . '/user/email-change/confirm/' . rawurlencode($token);

        if (!str_starts_with($confirmUrl, 'http://') && !str_starts_with($confirmUrl, 'https://')) {
            $confirmUrl = $baseUrl . (str_starts_with($confirmUrl, '/') ? '' : '/') . $confirmUrl;
        }

        $sender = $this->templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);

        if ($sender !== null) {
            return $sender->send('email_change', $newEmail, [
                'username' => $user->username,
                'app_name' => $appName,
                'confirm_url' => $confirmUrl,
                'action_url' => $confirmUrl,
                'new_email' => $newEmail,
            ], $locale);
        }

        if ($this->mailer === null) {
            return false;
        }

        $subject = $this->trans('mail.email_change_subject', ['app_name' => $appName], $locale);
        $body = $this->trans('mail.email_change_body', [
            'username' => $user->username,
            'app_name' => $appName,
            'url' => $confirmUrl,
        ], $locale);

        return $this->mailer->send($newEmail, $subject, $body);
    }

    public function trans(string $key, array $params = [], string $locale = 'tr'): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $params, $locale);
        }

        if (function_exists('__')) {
            return (string)__($key, $params);
        }

        return $key;
    }
}
