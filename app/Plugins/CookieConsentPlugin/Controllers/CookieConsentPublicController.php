<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Controllers;

use App\Http\Response;
use App\Plugins\CookieConsentPlugin\Infrastructure\Persistence\PdoCookieConsentRepository;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CookieConsentPublicController
{
    private CookieConsentService $service;
    private TemplateEngine $view;

    public function __construct(
        ?CookieConsentService $service = null,
        ?TemplateEngine $view = null
    ) {
        $this->service = $service ?? new CookieConsentService(new PdoCookieConsentRepository());
        $this->view = $view ?? new TemplateEngine();
    }

    public function kvkk(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);

        $html = $this->view->render('plugin.cookie_consent::public/kvkk', [
            'pageTitle' => (string)__('cookie_consent.kvkk_page_title'),
            'settings' => $settings,
            'activeLegalTab' => 'kvkk',
        ], 'layouts/main');

        return Response::html($html);
    }

    public function cookies(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);
        $cookies = $request->getCookieParams();
        $rawCookie = isset($cookies[CookieConsentService::COOKIE_NAME])
            ? (string)$cookies[CookieConsentService::COOKIE_NAME]
            : null;
        $currentConsent = $this->service->parseConsentCookie($rawCookie, (string)$settings['policy_version']);

        $html = $this->view->render('plugin.cookie_consent::public/cookies', [
            'pageTitle' => (string)__('cookie_consent.cookies_page_title'),
            'settings' => $settings,
            'categories' => $this->service->getCategories(),
            'inventory' => $this->service->getCookieInventory(),
            'thirdPartyProviders' => $this->service->getThirdPartyProviders(),
            'currentConsent' => $currentConsent,
            'activeLegalTab' => 'cookies',
        ], 'layouts/main');

        return Response::html($html);
    }

    public function privacy(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);

        $html = $this->view->render('plugin.cookie_consent::public/privacy', [
            'pageTitle' => (string)__('cookie_consent.privacy_page_title'),
            'settings' => $settings,
            'activeLegalTab' => 'privacy',
        ], 'layouts/main');

        return Response::html($html);
    }

    public function terms(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);

        $html = $this->view->render('plugin.cookie_consent::public/terms', [
            'pageTitle' => (string)__('cookie_consent.terms_page_title'),
            'settings' => $settings,
            'activeLegalTab' => 'terms',
        ], 'layouts/main');

        return Response::html($html);
    }
}
