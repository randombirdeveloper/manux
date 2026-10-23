<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Auth;

use App\Application\Auth\RegistrationFlowService;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Domain\Entities\User;
use App\Exceptions\ValidationException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class RegisterWebController
{
    public function __construct(
        private readonly Translator $translator,
        private readonly TemplateEngine $view,
        private readonly CommandBus $commandBus,
        private readonly SessionAuthenticatorInterface $session,
        private readonly RegistrationFlowService $registrationFlowService,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function showRegister(Psr7Request $request): Psr7Response
    {
        return $this->showRegisterAccount($request);
    }

    public function showRegisterAccount(Psr7Request $request): Psr7Response
    {
        if (AuthHelper::isAlreadyLoggedIn($this->session)) {
            return new Psr7Response(302, ['Location' => route('forum.index')], '');
        }

        if (!$this->registrationFlowService->isRegistrationOpen()) {
            $html = $this->view->render('auth/register-closed', [
                'title' => $this->trans('auth.registration_closed_title'),
                'reason' => $this->registrationFlowService->getRegistrationClosedReason(),
            ], 'layouts/auth');
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $params = $request->getQueryParams();
        $flowId = (string)($params['flow_id'] ?? '');
        $flow = $flowId !== '' ? $this->registrationFlowService->getFlow($flowId) : null;

        if ($flow === null) {
            $flowId = $this->registrationFlowService->initiateFlow();
            $flow = $this->registrationFlowService->getFlow($flowId);
        }

        $html = $this->view->render('auth/register-step1', [
            'title' => $this->trans('auth.register_step_1_title'),
            'flowId' => $flowId,
            'username' => (string)($flow['username'] ?? ''),
            'email' => (string)($flow['email'] ?? ''),
            'errors' => [],
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function processRegisterAccount(Psr7Request $request): Psr7Response
    {
        if (!$this->registrationFlowService->isRegistrationOpen()) {
            $html = $this->view->render('auth/register-closed', [
                'title' => $this->trans('auth.registration_closed_title'),
                'reason' => $this->registrationFlowService->getRegistrationClosedReason(),
            ], 'layouts/auth');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $flowId = trim((string)($body['flow_id'] ?? ''));
        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));

        if ($flowId === '') {
            $flowId = $this->registrationFlowService->initiateFlow();
        }

        try {
            $this->registrationFlowService->saveStep1($flowId, $username, $email);
        } catch (ValidationException $e) {
            $html = $this->view->render('auth/register-step1', [
                'title' => $this->trans('auth.register_step_1_title'),
                'flowId' => $flowId,
                'username' => $username,
                'email' => $email,
                'errors' => $e->getErrors(),
            ], 'layouts/auth');

            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $redirectUrl = route('register.security') . '?flow_id=' . rawurlencode($flowId);
        return new Psr7Response(302, ['Location' => $redirectUrl], '');
    }

    public function showRegisterSecurity(Psr7Request $request): Psr7Response
    {
        if (AuthHelper::isAlreadyLoggedIn($this->session)) {
            return new Psr7Response(302, ['Location' => route('forum.index')], '');
        }

        if (!$this->registrationFlowService->isRegistrationOpen()) {
            $html = $this->view->render('auth/register-closed', [
                'title' => $this->trans('auth.registration_closed_title'),
                'reason' => $this->registrationFlowService->getRegistrationClosedReason(),
            ], 'layouts/auth');
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $params = $request->getQueryParams();
        $flowId = (string)($params['flow_id'] ?? '');
        $flow = $this->registrationFlowService->getFlow($flowId);

        if ($flow === null || empty($flow['username']) || empty($flow['email'])) {
            return new Psr7Response(302, ['Location' => route('register')], '');
        }

        $termsServiceUrl = (string)($this->settings?->getSetting('terms_service_url', '') ?? '');
        $privacyPolicyUrl = (string)($this->settings?->getSetting('privacy_policy_url', '') ?? '');
        $termsRequired = (bool)($this->settings?->getSetting('terms_acceptance_required', false) ?? false);

        $html = $this->view->render('auth/register-step2', [
            'title' => $this->trans('auth.register_step_2_title'),
            'flowId' => $flowId,
            'username' => (string)$flow['username'],
            'email' => (string)$flow['email'],
            'termsServiceUrl' => $termsServiceUrl,
            'privacyPolicyUrl' => $privacyPolicyUrl,
            'termsRequired' => $termsRequired,
            'errors' => [],
        ], 'layouts/auth');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function processRegisterSecurity(Psr7Request $request): Psr7Response
    {
        if (!$this->registrationFlowService->isRegistrationOpen()) {
            $html = $this->view->render('auth/register-closed', [
                'title' => $this->trans('auth.registration_closed_title'),
                'reason' => $this->registrationFlowService->getRegistrationClosedReason(),
            ], 'layouts/auth');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $flowId = trim((string)($body['flow_id'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $passwordConfirmation = (string)($body['password_confirmation'] ?? '');
        $termsAgreed = !empty($body['terms_agree']);

        $flow = $this->registrationFlowService->getFlow($flowId);
        if ($flow === null) {
            return new Psr7Response(302, ['Location' => route('register')], '');
        }

        $currentLocale = (string)($_SESSION['locale'] ?? 'tr');

        try {
            $result = $this->registrationFlowService->completeStep2(
                $flowId,
                $password,
                $passwordConfirmation,
                $termsAgreed,
                $currentLocale
            );
        } catch (ValidationException $e) {
            $termsServiceUrl = (string)($this->settings?->getSetting('terms_service_url', '') ?? '');
            $privacyPolicyUrl = (string)($this->settings?->getSetting('privacy_policy_url', '') ?? '');
            $termsRequired = (bool)($this->settings?->getSetting('terms_acceptance_required', false) ?? false);

            $html = $this->view->render('auth/register-step2', [
                'title' => $this->trans('auth.register_step_2_title'),
                'flowId' => $flowId,
                'username' => (string)($flow['username'] ?? ''),
                'email' => (string)($flow['email'] ?? ''),
                'termsServiceUrl' => $termsServiceUrl,
                'privacyPolicyUrl' => $privacyPolicyUrl,
                'termsRequired' => $termsRequired,
                'errors' => $e->getErrors(),
            ], 'layouts/auth');

            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if (!empty($result['requires_verification'])) {
            $user = $result['user'];
            if ($user instanceof User) {
                $_SESSION['unverified_user_id'] = (int)$user->id;
                $_SESSION['unverified_user_email'] = $user->email;
            }
            return new Psr7Response(302, ['Location' => route('verification.notice')], '');
        }

        return new Psr7Response(302, ['Location' => route('forum.index')], '');
    }

    public function register(Psr7Request $request): Psr7Response
    {
        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json') || str_contains($request->getHeaderLine('Content-Type'), 'application/json');

        if (!$this->registrationFlowService->isRegistrationOpen()) {
            if ($isJson) {
                return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $this->registrationFlowService->getRegistrationClosedReason()]));
            }
            $html = $this->view->render('auth/register-closed', [
                'title' => $this->trans('auth.registration_closed_title'),
                'reason' => $this->registrationFlowService->getRegistrationClosedReason(),
            ], 'layouts/auth');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        if (!$isJson && isset($body['password_confirmation']) && isset($body['flow_id'])) {
            return $this->processRegisterSecurity($request);
        }

        if (!$isJson && !isset($body['password'])) {
            return $this->processRegisterAccount($request);
        }

        $username = trim((string)($body['username'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($username === '' && $email !== '') {
            $username = explode('@', $email)[0] . '_' . substr(bin2hex(random_bytes(2)), 0, 4);
        }

        if ($username === '' || $email === '' || $password === '') {
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $this->trans('errors.validation_failed')]));
            }
            return $this->showRegisterAccount($request);
        }

        try {
            $this->commandBus->dispatch(new RegisterUserCommand($username, $email, $password));
        } catch (ValidationException $e) {
            if ($isJson) {
                return new Psr7Response(422, ['Content-Type' => 'application/json'], (string)json_encode(['error' => $e->getMessage()]));
            }
            $html = $this->view->render('auth/register-step1', [
                'title' => $this->trans('auth.register_step_1_title'),
                'flowId' => $this->registrationFlowService->initiateFlow(),
                'username' => $username,
                'email' => $email,
                'errors' => $e->getErrors(),
            ], 'layouts/auth');
            return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if ($isJson) {
            return new Psr7Response(201, ['Content-Type' => 'application/json'], (string)json_encode(['success' => true, 'message' => 'User registered successfully']));
        }

        return new Psr7Response(302, ['Location' => route('forum.index')], '');
    }

    private function trans(string $key, array $replace = []): string
    {
        return $this->translator->trans($key, $replace);
    }
}
