<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Application\Auth\EmailVerificationService;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\TemplateEngine;

class EmailVerificationWebController
{
    public function __construct(
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly EmailVerificationService $emailVerificationService,
        private readonly ?UserRepositoryInterface $userRepository = null
    ) {
    }

    public function showVerificationNotice(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['unverified_user_id'] ?? ($_SESSION['user_id'] ?? 0));
        $email = (string)($_SESSION['unverified_user_email'] ?? '');

        if ($email === '' && $userId > 0) {
            $user = $this->userRepository?->find($userId);
            if ($user instanceof User) {
                $email = $user->email;
            }
        }

        $cooldown = $userId > 0 ? $this->emailVerificationService->getCooldownRemaining($userId) : 0;

        $html = $this->view->render('auth/verification-notice', [
            'title' => $this->trans('auth.verification_notice_title'),
            'email' => $email,
            'userId' => $userId,
            'cooldown' => $cooldown,
            'success' => null,
            'error' => null,
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function resendVerification(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['unverified_user_id'] ?? ($_SESSION['user_id'] ?? 0));

        if ($userId <= 0) {
            return new Psr7Response(302, ['Location' => route('login')], '');
        }

        $user = $this->userRepository?->find($userId);
        if (!$user instanceof User) {
            return new Psr7Response(302, ['Location' => route('login')], '');
        }

        if (!$this->emailVerificationService->canResend($userId)) {
            $cooldown = $this->emailVerificationService->getCooldownRemaining($userId);
            $html = $this->view->render('auth/verification-notice', [
                'title' => $this->trans('auth.verification_notice_title'),
                'email' => $user->email,
                'userId' => $userId,
                'cooldown' => $cooldown,
                'error' => $this->trans('auth.too_many_attempts', ['seconds' => $cooldown]),
                'success' => null,
            ], 'layouts/auth');
            return new Psr7Response(429, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $currentLocale = (string)($_SESSION['locale'] ?? 'tr');
        $this->emailVerificationService->sendVerificationEmail($user, $currentLocale);

        $html = $this->view->render('auth/verification-notice', [
            'title' => $this->trans('auth.verification_notice_title'),
            'email' => $user->email,
            'userId' => $userId,
            'cooldown' => EmailVerificationService::RESEND_COOLDOWN_SECONDS,
            'success' => $this->trans('auth.verification_email_sent'),
            'error' => null,
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function showVerificationConfirm(Psr7Request $request): Psr7Response
    {
        $routeParams = (array)$request->getAttribute('params', []);
        $token = (string)($routeParams['token'] ?? ($request->getQueryParams()['token'] ?? ''));

        $check = $this->emailVerificationService->verifyTokenForView($token);

        if ($check['status'] === 'valid') {
            $user = $check['user'];
            $html = $this->view->render('auth/verification-confirm', [
                'title' => $this->trans('auth.verification_confirm_title'),
                'token' => $token,
                'email' => $user instanceof User ? $user->email : '',
            ], 'layouts/auth');
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $html = $this->view->render('auth/verification-status', [
            'title' => $this->trans('auth.verification_title'),
            'status' => $check['status'],
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function confirmVerification(Psr7Request $request): Psr7Response
    {
        $routeParams = (array)$request->getAttribute('params', []);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $token = (string)($routeParams['token'] ?? ($body['token'] ?? ''));

        $result = $this->emailVerificationService->confirmVerification($token);

        $html = $this->view->render('auth/verification-status', [
            'title' => $this->trans('auth.verification_title'),
            'status' => $result['status'],
        ], 'layouts/auth');

        $statusCode = ($result['status'] === 'success' || $result['status'] === 'already_verified') ? 200 : 400;

        return new Psr7Response($statusCode, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    private function trans(string $key, array $replace = []): string
    {
        return $this->translator->trans($key, $replace);
    }
}
