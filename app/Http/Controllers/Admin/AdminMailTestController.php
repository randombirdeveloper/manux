<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Mail\MailTestService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminMailTestController extends AbstractAdminController
{
    public function __construct(
        private readonly MailTestService $mailService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $mailConfig = $this->mailService->getMailConfig();

        if (str_contains($accept, 'application/json')) {
            return $this->json(['config' => $mailConfig]);
        }

        return $this->render('admin/mail-test/index', [
            'pageTitle' => $this->trans('admin.modules.mail_test.title'),
            'activeRoute' => 'mail_test',
            'config' => $mailConfig,
        ]);
    }

    public function sendTest(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);

        $recipient = trim((string)($body['recipient'] ?? ''));
        $subject = trim((string)($body['subject'] ?? $this->trans('admin.modules.mail_test.preview_subject')));
        $messageBody = trim((string)($body['body'] ?? $this->trans('admin.modules.mail_test.preview_body')));

        $success = $this->mailService->sendTest($recipient, $subject, $messageBody);

        if ($success) {
            $this->flashSuccess($this->trans('admin.modules.mail_test.test_success'));
        } else {
            $this->flashError($this->trans('admin.modules.mail_test.test_failed'));
        }

        return $this->redirect(route('admin.mail_test'));
    }
}
