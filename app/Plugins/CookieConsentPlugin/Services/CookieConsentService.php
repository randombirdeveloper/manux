<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Services;

use App\Plugins\CookieConsentPlugin\Domain\ConsentRecord;
use App\Plugins\CookieConsentPlugin\Domain\CookieConsentRepositoryInterface;

final class CookieConsentService
{
    public const string COOKIE_NAME = 'manux_cookie_consent';

    public function __construct(
        private CookieConsentRepositoryInterface $repository
    ) {
    }

    public function getDefaultSettings(): array
    {
        return [
            'banner_enabled' => '1',
            'banner_position' => 'bottom_bar',
            'consent_mode' => 'advanced',
            'policy_version' => '1.0',
            'cookie_expiry_days' => '365',
            'show_floating_trigger' => '1',
            'third_party_gate_enabled' => '1',
            'hosting_law_5651_enabled' => '1',
            'data_controller_name' => (string)config('app.name', 'Manux Forum'),
            'data_controller_email' => 'kvkk@example.com',
            'data_controller_address' => 'İstanbul, Türkiye',
            'data_controller_kep' => 'forum@hs01.kep.tr',
        ];
    }

    public function getSettings(string $tenantId = 'default'): array
    {
        $defaults = $this->getDefaultSettings();
        $stored = $this->repository->getSettings($tenantId);

        return array_merge($defaults, $stored);
    }

    public function updateSettings(array $input, string $tenantId = 'default'): array
    {
        $defaults = $this->getDefaultSettings();
        $clean = [];

        $booleanKeys = [
            'banner_enabled',
            'show_floating_trigger',
            'third_party_gate_enabled',
            'hosting_law_5651_enabled',
        ];

        foreach ($booleanKeys as $bKey) {
            $clean[$bKey] = !empty($input[$bKey]) && $input[$bKey] !== '0' ? '1' : '0';
        }

        $position = (string)($input['banner_position'] ?? $defaults['banner_position']);
        $clean['banner_position'] = in_array($position, ['bottom_bar', 'bottom_left', 'bottom_right'], true)
            ? $position
            : 'bottom_bar';

        $mode = (string)($input['consent_mode'] ?? $defaults['consent_mode']);
        $clean['consent_mode'] = in_array($mode, ['advanced', 'simple'], true) ? $mode : 'advanced';

        $version = trim((string)($input['policy_version'] ?? $defaults['policy_version']));
        $clean['policy_version'] = $version !== '' ? mb_substr($version, 0, 24, 'UTF-8') : '1.0';

        $days = max(1, min(730, (int)($input['cookie_expiry_days'] ?? 365)));
        $clean['cookie_expiry_days'] = (string)$days;

        $textKeys = [
            'data_controller_name',
            'data_controller_email',
            'data_controller_address',
            'data_controller_kep',
        ];

        foreach ($textKeys as $tKey) {
            $val = trim((string)($input[$tKey] ?? $defaults[$tKey]));
            $clean[$tKey] = $val !== '' ? mb_substr($val, 0, 190, 'UTF-8') : $defaults[$tKey];
        }

        $this->repository->saveSettings($clean, $tenantId);

        return array_merge($defaults, $clean);
    }

    public function getCategories(): array
    {
        return [
            'necessary' => [
                'key' => 'necessary',
                'required' => true,
                'default' => true,
                'icon' => 'fa-shield-halved',
                'title_key' => 'cookie_consent.cat_necessary_title',
                'desc_key' => 'cookie_consent.cat_necessary_desc',
                'legal_basis_key' => 'cookie_consent.cat_necessary_basis',
            ],
            'functional' => [
                'key' => 'functional',
                'required' => false,
                'default' => false,
                'icon' => 'fa-sliders',
                'title_key' => 'cookie_consent.cat_functional_title',
                'desc_key' => 'cookie_consent.cat_functional_desc',
                'legal_basis_key' => 'cookie_consent.cat_functional_basis',
            ],
            'analytics' => [
                'key' => 'analytics',
                'required' => false,
                'default' => false,
                'icon' => 'fa-chart-line',
                'title_key' => 'cookie_consent.cat_analytics_title',
                'desc_key' => 'cookie_consent.cat_analytics_desc',
                'legal_basis_key' => 'cookie_consent.cat_analytics_basis',
            ],
            'marketing' => [
                'key' => 'marketing',
                'required' => false,
                'default' => false,
                'icon' => 'fa-share-nodes',
                'title_key' => 'cookie_consent.cat_marketing_title',
                'desc_key' => 'cookie_consent.cat_marketing_desc',
                'legal_basis_key' => 'cookie_consent.cat_marketing_basis',
            ],
        ];
    }

    public function getCookieInventory(): array
    {
        return [
            [
                'name' => 'PHPSESSID / forum_session',
                'provider' => '1. Taraf (Forum)',
                'category' => 'necessary',
                'duration_key' => 'cookie_consent.duration_session',
                'purpose_key' => 'cookie_consent.inv_session_desc',
            ],
            [
                'name' => 'csrf_token / XSRF-TOKEN',
                'provider' => '1. Taraf (Forum)',
                'category' => 'necessary',
                'duration_key' => 'cookie_consent.duration_session',
                'purpose_key' => 'cookie_consent.inv_csrf_desc',
            ],
            [
                'name' => self::COOKIE_NAME,
                'provider' => '1. Taraf (Forum)',
                'category' => 'necessary',
                'duration_key' => 'cookie_consent.duration_1year',
                'purpose_key' => 'cookie_consent.inv_consent_desc',
            ],
            [
                'name' => 'theme_mode / theme_accent / locale',
                'provider' => '1. Taraf (Forum)',
                'category' => 'functional',
                'duration_key' => 'cookie_consent.duration_1year',
                'purpose_key' => 'cookie_consent.inv_theme_desc',
            ],
            [
                'name' => 'topic_drafts / editor_autosave',
                'provider' => '1. Taraf (LocalStorage)',
                'category' => 'functional',
                'duration_key' => 'cookie_consent.duration_persistent',
                'purpose_key' => 'cookie_consent.inv_draft_desc',
            ],
            [
                'name' => '_ga / _ga_* / forum_analytics',
                'provider' => 'Google / Forum Analytics',
                'category' => 'analytics',
                'duration_key' => 'cookie_consent.duration_2years',
                'purpose_key' => 'cookie_consent.inv_analytics_desc',
            ],
            [
                'name' => 'VISITOR_INFO1_LIVE / YSC / twid',
                'provider' => 'YouTube / X / Reddit / Spotify',
                'category' => 'marketing',
                'duration_key' => 'cookie_consent.duration_6months',
                'purpose_key' => 'cookie_consent.inv_embed_desc',
            ],
        ];
    }

    public function getThirdPartyProviders(): array
    {
        return [
            ['id' => 'youtube', 'name' => 'YouTube (Google)', 'icon' => 'fa-brands fa-youtube'],
            ['id' => 'twitter', 'name' => 'X (Twitter)', 'icon' => 'fa-brands fa-x-twitter'],
            ['id' => 'reddit', 'name' => 'Reddit', 'icon' => 'fa-brands fa-reddit'],
            ['id' => 'spotify', 'name' => 'Spotify', 'icon' => 'fa-brands fa-spotify'],
            ['id' => 'twitch', 'name' => 'Twitch', 'icon' => 'fa-brands fa-twitch'],
            ['id' => 'tiktok', 'name' => 'TikTok', 'icon' => 'fa-brands fa-tiktok'],
        ];
    }

    public function parseConsentCookie(?string $rawCookie, string $expectedVersion = '1.0'): ?array
    {
        if ($rawCookie === null || trim($rawCookie) === '') {
            return null;
        }

        $decoded = json_decode($rawCookie, true);
        if (!is_array($decoded)) {
            $decoded = json_decode(rawurldecode($rawCookie), true);
        }

        if (!is_array($decoded)) {
            return null;
        }

        $version = (string)($decoded['version'] ?? '');
        if ($version === '' || $version !== $expectedVersion) {
            return null;
        }

        return [
            'token' => (string)($decoded['token'] ?? ''),
            'version' => $version,
            'necessary' => true,
            'functional' => !empty($decoded['functional']),
            'analytics' => !empty($decoded['analytics']),
            'marketing' => !empty($decoded['marketing']),
            'mode' => (string)($decoded['mode'] ?? 'custom'),
            'updated_at' => (string)($decoded['updated_at'] ?? ''),
        ];
    }

    public function recordConsent(
        array $payload,
        string $tenantId = 'default',
        ?int $userId = null,
        string $ipAddress = '',
        string $userAgent = ''
    ): array {
        $settings = $this->getSettings($tenantId);
        $version = (string)$settings['policy_version'];
        $mode = (string)($payload['mode'] ?? 'custom');

        if ($mode === 'accept_all') {
            $functional = true;
            $analytics = true;
            $marketing = true;
        } elseif ($mode === 'reject_optional') {
            $functional = false;
            $analytics = false;
            $marketing = false;
        } else {
            $mode = 'custom';
            $functional = !empty($payload['functional']);
            $analytics = !empty($payload['analytics']);
            $marketing = !empty($payload['marketing']);
        }

        $existingToken = isset($payload['token']) && is_string($payload['token']) ? trim($payload['token']) : '';
        $token = ($existingToken !== '' && strlen($existingToken) <= 64)
            ? preg_replace('/[^a-zA-Z0-9\-_]/', '', $existingToken)
            : bin2hex(random_bytes(16));
        if ($token === '' || $token === null) {
            $token = bin2hex(random_bytes(16));
        }

        $ipHash = hash('sha256', $ipAddress . '|' . $tenantId);
        $now = gmdate('Y-m-d\TH:i:s\Z');

        $record = new ConsentRecord(
            tenantId: $tenantId,
            consentToken: $token,
            userId: ($userId !== null && $userId > 0) ? $userId : null,
            ipHash: $ipHash,
            userAgent: $userAgent,
            policyVersion: $version,
            necessary: true,
            functional: $functional,
            analytics: $analytics,
            marketing: $marketing,
            decisionMode: $mode,
            createdAt: date('Y-m-d H:i:s')
        );

        $this->repository->logConsent($record);

        return [
            'token' => $token,
            'version' => $version,
            'necessary' => true,
            'functional' => $functional,
            'analytics' => $analytics,
            'marketing' => $marketing,
            'mode' => $mode,
            'updated_at' => $now,
            'expiry_days' => (int)$settings['cookie_expiry_days'],
        ];
    }
}
