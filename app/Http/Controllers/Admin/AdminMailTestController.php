<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Core\Config;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Notifications\MailerInterface;
use App\View\TemplateEngine;

class AdminMailTestController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private MailerInterface $mailer;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?MailerInterface $mailer = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->mailer = $mailer ?? app(MailerInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $mailConfig = $this->getMailConfig();

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse(['config' => $mailConfig]);
        }

        $html = $this->view->render('admin/mail-test/index', [
            'pageTitle' => $this->translator->trans('admin.modules.mail_test.title'),
            'activeRoute' => 'mail_test',
            'config' => $mailConfig,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function sendTest(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $recipient = trim((string)($body['recipient'] ?? ''));
        $subject = trim((string)($body['subject'] ?? $this->translator->trans('admin.modules.mail_test.preview_subject')));
        $messageBody = trim((string)($body['body'] ?? $this->translator->trans('admin.modules.mail_test.preview_body')));

        $success = false;
        if ($this->mailer->isEnabled() && $recipient !== '') {
            try {
                $success = $this->mailer->send($recipient, $subject, $messageBody);
            } catch (\Throwable) {
                $success = false;
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if ($success) {
            $_SESSION['flash_success'] = $this->translator->trans('admin.modules.mail_test.test_success');
        } else {
            $_SESSION['flash_error'] = $this->translator->trans('admin.modules.mail_test.test_failed');
        }

        return new Psr7Response(302, ['Location' => route('admin.mail_test')]);
    }

    private function getMailConfig(): array
    {
        return [
            'driver' => (string)Config::get('mail.driver', $_ENV['MAIL_DRIVER'] ?? 'disabled'),
            'host' => (string)Config::get('mail.smtp.host', $_ENV['MAIL_HOST'] ?? ''),
            'port' => (int)Config::get('mail.smtp.port', $_ENV['MAIL_PORT'] ?? 0),
            'encryption' => (string)Config::get('mail.smtp.encryption', $_ENV['MAIL_ENCRYPTION'] ?? ''),
            'from_address' => (string)Config::get('mail.smtp.from_address', $_ENV['MAIL_FROM_ADDRESS'] ?? ''),
        ];
    }
}
