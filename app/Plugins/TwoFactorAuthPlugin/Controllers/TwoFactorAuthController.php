<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use App\View\TemplateEngine;

class TwoFactorAuthController
{
    private TemplateEngine $view;
    private Translator $translator;
    private TwoFactorAuthService $service;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?TwoFactorAuthService $service = null
    ) {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
        $this->service = $service ?? new TwoFactorAuthService();
    }

    public function showSetup(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return new Psr7Response(302, ['Location' => route('login')]);
        }

        $secret = $this->service->generateSecret();
        $recoveryCodes = $this->service->generateRecoveryCodes();
        $_SESSION['2fa_pending_secret'] = $secret;
        $_SESSION['2fa_pending_codes'] = $recoveryCodes;

        $html = $this->view->render('auth/2fa_setup', [
            'secret' => $secret,
            'recoveryCodes' => $recoveryCodes,
            'pageTitle' => $this->translator->trans('plugins.two_factor.setup_title'),
        ], 'layouts/app');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function verifyAndEnable(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return new Psr7Response(302, ['Location' => route('login')]);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $code = trim((string)($body['code'] ?? ''));
        $secret = (string)($_SESSION['2fa_pending_secret'] ?? '');
        $codes = (array)($_SESSION['2fa_pending_codes'] ?? []);

        if ($secret === '' || !$this->service->verifyCode($secret, $code)) {
            $_SESSION['flash_error'] = $this->translator->trans('plugins.two_factor.invalid_code');
            return new Psr7Response(302, ['Location' => route('2fa.setup')]);
        }

        $this->service->enableTwoFactor($userId, $secret, $codes);
        unset($_SESSION['2fa_pending_secret'], $_SESSION['2fa_pending_codes']);

        $_SESSION['flash_success'] = $this->translator->trans('plugins.two_factor.enabled_success');
        return new Psr7Response(302, ['Location' => function_exists('route') ? route('forum.index') : '/']);
    }

    public function disable(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId > 0) {
            $this->service->disableTwoFactor($userId);
            $_SESSION['flash_success'] = $this->translator->trans('plugins.two_factor.disabled_success');
        }

        return new Psr7Response(302, ['Location' => function_exists('route') ? route('forum.index') : '/']);
    }
}
