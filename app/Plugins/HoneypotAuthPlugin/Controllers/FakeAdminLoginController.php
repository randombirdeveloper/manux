<?php

declare(strict_types=1);

namespace App\Plugins\HoneypotAuthPlugin\Controllers;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\IdentityAccess\Domain\Repository\HoneypotRepositoryInterface;
use App\View\TemplateEngine;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Throwable;

final class FakeAdminLoginController
{
    private readonly ?HoneypotRepositoryInterface $repository;
    private readonly TemplateEngine $view;
    private readonly LoggerInterface $logger;

    public function __construct(
        mixed $repository = null,
        ?TemplateEngine $view = null,
        ?LoggerInterface $logger = null
    ) {
        if ($repository instanceof HoneypotRepositoryInterface) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(HoneypotRepositoryInterface::class)) {
            $this->repository = app(HoneypotRepositoryInterface::class);
        } elseif (is_object($repository)) {
            $repoClass = 'App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseHoneypotRepository';
            $this->repository = class_exists($repoClass) ? new $repoClass($repository) : null;
        } else {
            $this->repository = null;
        }

        $this->view = $view ?? new TemplateEngine();
        $this->logger = $logger ?? new NullLogger();
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        return $this->response($request, null, 200);
    }

    public function handleLoginAttempt(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        $username = '';
        $password = '';
        if (is_array($body)) {
            $username = trim((string)($body['username'] ?? ''));
            $password = (string)($body['password'] ?? '');
        }

        if ($username !== '' || $password !== '') {
            $this->logAttempt(
                $username,
                $password,
                (string)($request->getServerParams()['REMOTE_ADDR'] ?? $_SERVER['REMOTE_ADDR'] ?? ''),
                $request->getHeaderLine('User-Agent')
            );
        }

        return $this->response($request, __('messages.invalid_credentials'), 401);
    }

    private function response(Psr7Request $request, ?string $errorMessage, int $status): Psr7Response
    {
        $actionUrl = $request->getUri()->getPath();
        $form = FormBuilder::create($actionUrl, 'POST')
            ->setSubmitLabel(__('admin.login.submit'))
            ->setSubmitClass('w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 transition-all')
            ->text('username', [
                'label' => __('admin.login.username_or_email'),
                'placeholder' => __('admin.login.username_placeholder'),
                'required' => true,
                'icon' => 'fa-user',
            ])
            ->password('password', [
                'label' => __('admin.login.password'),
                'placeholder' => __('admin.login.password_placeholder'),
                'required' => true,
                'icon' => 'fa-lock',
            ])
            ->checkbox('remember', ['label' => __('admin.login.remember')]);
        $html = $this->view->render('admin/login/honeypot', [
            'pageTitle' => __('admin.login.title'),
            'formHtml' => $form->render(),
            'errorMessage' => $errorMessage,
        ], null);

        return new Psr7Response($status, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    private function logAttempt(string $username, string $password, string $ip, string $userAgent): void
    {
        try {
            $this->repository->logAttempt($username, $password, $ip, $userAgent);
        } catch (Throwable $exception) {
            $this->logger->error(__('errors.honeypot_audit_failed'), ['exception_class' => $exception::class]);
        }
    }
}
