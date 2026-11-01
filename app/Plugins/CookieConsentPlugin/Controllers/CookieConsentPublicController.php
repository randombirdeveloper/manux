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

        $html = $this->view->render(
            'plugin.cookie_consent::public/kvkk',
            $this->buildLegalViewData($settings, 'kvkk', 'cookie_consent.kvkk_page_title'),
            'layouts/main'
        );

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

        $data = $this->buildLegalViewData($settings, 'cookies', 'cookie_consent.cookies_page_title');
        $data['categories'] = $this->service->getCategories();
        $data['inventory'] = $this->service->getCookieInventory();
        $data['thirdPartyProviders'] = $this->service->getThirdPartyProviders();
        $data['currentConsent'] = $currentConsent;

        $html = $this->view->render('plugin.cookie_consent::public/cookies', $data, 'layouts/main');

        return Response::html($html);
    }

    public function privacy(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);

        $html = $this->view->render(
            'plugin.cookie_consent::public/privacy',
            $this->buildLegalViewData($settings, 'privacy', 'cookie_consent.privacy_page_title'),
            'layouts/main'
        );

        return Response::html($html);
    }

    public function terms(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);

        $html = $this->view->render(
            'plugin.cookie_consent::public/terms',
            $this->buildLegalViewData($settings, 'terms', 'cookie_consent.terms_page_title'),
            'layouts/main'
        );

        return Response::html($html);
    }

    private function buildLegalViewData(array $settings, string $tab, string $titleKey): array
    {
        return [
            'pageTitle' => (string)__($titleKey),
            'settings' => $settings,
            'activeLegalTab' => $tab,
            'controllerName' => (string)($settings['data_controller_name'] ?? 'Manux'),
            'controllerEmail' => (string)($settings['data_controller_email'] ?? 'kvkk@example.com'),
            'controllerKep' => (string)($settings['data_controller_kep'] ?? 'forum@hs01.kep.tr'),
            'controllerAddress' => (string)($settings['data_controller_address'] ?? 'İstanbul, Türkiye'),
            'show5651' => ($settings['hosting_law_5651_enabled'] ?? '1') === '1',
            'policyVersion' => (string)($settings['policy_version'] ?? '1.0'),
        ];
    }
}
