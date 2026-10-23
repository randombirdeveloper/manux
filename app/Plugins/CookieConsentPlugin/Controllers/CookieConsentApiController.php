<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Controllers;

use App\Http\Response;
use App\Plugins\CookieConsentPlugin\Infrastructure\Persistence\PdoCookieConsentRepository;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class CookieConsentApiController
{
    private CookieConsentService $service;

    public function __construct(?CookieConsentService $service = null)
    {
        $this->service = $service ?? new CookieConsentService(new PdoCookieConsentRepository());
    }

    public function save(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $rawBody = (string)$request->getBody();
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            $parsed = $request->getParsedBody();
            $data = is_array($parsed) ? $parsed : [];
        }

        $cookies = $request->getCookieParams();
        if (empty($data['token']) && isset($cookies[CookieConsentService::COOKIE_NAME])) {
            $existing = $this->service->parseConsentCookie(
                (string)$cookies[CookieConsentService::COOKIE_NAME],
                (string)$this->service->getSettings($tenantId)['policy_version']
            );
            if ($existing !== null && !empty($existing['token'])) {
                $data['token'] = $existing['token'];
            }
        }

        $server = $request->getServerParams();
        $ipAddress = (string)($server['REMOTE_ADDR'] ?? '127.0.0.1');
        $userAgent = (string)$request->getHeaderLine('User-Agent');
        $userIdAttr = $request->getAttribute('user_id') ?? ($_SESSION['user_id'] ?? null);
        $userId = is_numeric($userIdAttr) && (int)$userIdAttr > 0 ? (int)$userIdAttr : null;

        $consent = $this->service->recordConsent($data, $tenantId, $userId, $ipAddress, $userAgent);
        $expirySeconds = max(86400, ((int)$consent['expiry_days']) * 86400);
        $expiresAt = gmdate('D, d M Y H:i:s \G\M\T', time() + $expirySeconds);

        $cookiePayload = rawurlencode((string)json_encode([
            'token' => $consent['token'],
            'version' => $consent['version'],
            'necessary' => true,
            'functional' => $consent['functional'],
            'analytics' => $consent['analytics'],
            'marketing' => $consent['marketing'],
            'mode' => $consent['mode'],
            'updated_at' => $consent['updated_at'],
        ], JSON_UNESCAPED_SLASHES));

        $cookieHeader = sprintf(
            '%s=%s; Expires=%s; Max-Age=%d; Path=/; SameSite=Lax',
            CookieConsentService::COOKIE_NAME,
            $cookiePayload,
            $expiresAt,
            $expirySeconds
        );

        return Response::json([
            'success' => true,
            'consent' => $consent,
        ], 200, [
            'Set-Cookie' => $cookieHeader,
        ]);
    }

    public function status(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);
        $cookies = $request->getCookieParams();
        $rawCookie = isset($cookies[CookieConsentService::COOKIE_NAME])
            ? (string)$cookies[CookieConsentService::COOKIE_NAME]
            : null;

        $consent = $this->service->parseConsentCookie($rawCookie, (string)$settings['policy_version']);

        return Response::json([
            'has_consent' => $consent !== null,
            'policy_version' => (string)$settings['policy_version'],
            'consent_mode' => (string)$settings['consent_mode'],
            'consent' => $consent,
            'categories' => array_keys($this->service->getCategories()),
        ]);
    }
}
