<?php

declare(strict_types=1);

namespace App\Mail\Application\Services;

use App\Core\Config;
use App\Mail\Domain\Contracts\MailBrandingProviderInterface;
use App\Mail\Domain\ValueObjects\MailBranding;
use App\Modules\Experience\Application\Service\ThemeDefaultsService;
use App\Settings\SettingsSchemaManager;
use App\View\ThemeManager;

final class MailBrandingResolver implements MailBrandingProviderInterface
{
    private const ACCENT_PALETTES = [
        'crimson' => '#E11D48',
        'emerald' => '#10B981',
        'indigo' => '#6366F1',
        'amber' => '#F59E0B',
        'cyan' => '#06B6D4',
    ];

    public function __construct(
        private readonly ?ThemeDefaultsService $themeDefaultsService = null,
        private readonly ?ThemeManager $themeManager = null,
        private readonly ?SettingsSchemaManager $settingsManager = null
    ) {
    }

    public function getBranding(string $tenantId = 'default'): MailBranding
    {
        $themeManager = $this->themeManager ?? (function_exists('app') && app()->has(ThemeManager::class) ? app(ThemeManager::class) : new ThemeManager());
        $activeTheme = $themeManager->getActiveTheme();

        $defaultsService = $this->themeDefaultsService ?? (function_exists('app') && app()->has(ThemeDefaultsService::class) ? app(ThemeDefaultsService::class) : new ThemeDefaultsService());
        $themeDefaults = $defaultsService->getDefaults($activeTheme, $tenantId);

        $settings = $this->settingsManager ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : null);

        $siteName = (string)($settings?->getSetting('site_name', defined('APP_NAME') ? APP_NAME : 'Forum') ?? Config::get('app.name', 'Forum'));
        $siteUrl = (string)($settings?->getSetting('site_url', $_ENV['APP_URL'] ?? 'http://localhost:8080') ?? Config::get('app.url', 'http://localhost:8080'));
        $footerText = (string)($settings?->getSetting('site_footer_text', '') ?? '');
        $logoUrl = null;

        $mode = (string)($themeDefaults['mode'] ?? 'dark');
        $rawAccent = (string)($themeDefaults['accent'] ?? 'crimson');
        $primaryColor = $this->resolveAccentColor($rawAccent);

        $modeColors = $themeDefaults['mode_colors'][$mode] ?? $defaultsService->getBaseTokensForMode($mode);

        $backgroundColor = $modeColors['--color-bg'] ?? ($mode === 'light' ? '#F5F7FA' : '#0D1016');
        $surfaceColor = $modeColors['--color-surface'] ?? ($mode === 'light' ? '#FFFFFF' : '#151A23');
        $textColor = $modeColors['--color-text'] ?? ($mode === 'light' ? '#172033' : '#F1F5F9');
        $textMutedColor = $modeColors['--color-text-muted'] ?? ($mode === 'light' ? '#526176' : '#A8B3C5');
        $borderColor = $modeColors['--color-border'] ?? ($mode === 'light' ? '#D5DCE6' : '#2B3443');

        return new MailBranding(
            siteName: $siteName,
            siteUrl: rtrim($siteUrl, '/'),
            logoUrl: $logoUrl,
            primaryColor: $primaryColor,
            surfaceColor: $surfaceColor,
            backgroundColor: $backgroundColor,
            textColor: $textColor,
            textMutedColor: $textMutedColor,
            borderColor: $borderColor,
            footerText: $footerText,
            mode: $mode,
            accent: $rawAccent
        );
    }

    private function resolveAccentColor(string $accent): string
    {
        $clean = strtolower(trim($accent));
        if (isset(self::ACCENT_PALETTES[$clean])) {
            return self::ACCENT_PALETTES[$clean];
        }

        if (preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            return $accent;
        }

        return self::ACCENT_PALETTES['crimson'];
    }
}
