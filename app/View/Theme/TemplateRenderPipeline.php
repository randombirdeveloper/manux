<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Events\Hook;
use App\Modules\Experience\Application\Service\ThemeDefaultsService;
use App\View\ShortcodeEngine;
use App\View\TemplateModificationEngine;
use App\View\ThemeManager;

final class TemplateRenderPipeline
{
    private array $themeContextCache = [];

    public function __construct(
        private readonly ThemeManager $themeManager,
        private readonly ?ThemeDefaultsService $themeDefaultsService = null
    ) {
    }

    public function resolveThemeContextData(): array
    {
        $activeSlug = $this->themeManager->getActiveTheme();
        if (isset($this->themeContextCache[$activeSlug])) {
            return $this->themeContextCache[$activeSlug];
        }

        return ThemeIsolationGuard::resolveContextWithFallback($this->themeManager, function (): array {
            $themeContext = $this->themeManager->getContext();
            $cacheKey = implode(':', [
                $themeContext->theme->slug,
                $themeContext->locale,
                $themeContext->rightToLeft ? '1' : '0',
                $themeContext->tenantId,
                $themeContext->preview ? '1' : '0',
            ]);
            if (isset($this->themeContextCache[$cacheKey])) {
                return $this->themeContextCache[$cacheKey];
            }

            $tokenResolver = new ThemeTokenResolver($this->themeManager);
            $tokens = $tokenResolver->resolve($themeContext->theme->slug);
            $settingsSchema = new ThemeSettingsSchema($this->themeManager);
            $settings = $settingsSchema->defaults($themeContext->theme->slug);

            if ($this->themeDefaultsService !== null) {
                $storedSettings = $this->themeDefaultsService->getDefaults(
                    $themeContext->theme->slug,
                    $themeContext->tenantId
                );
                $knownSettings = array_intersect_key(
                    $storedSettings,
                    (array)($settingsSchema->schema($themeContext->theme->slug)['properties'] ?? [])
                );
                $settings = array_replace($settings, $knownSettings);
            }

            $resolved = [
                'slug' => $themeContext->theme->slug,
                'locale' => $themeContext->locale,
                'rtl' => $themeContext->rightToLeft,
                'preview' => $themeContext->preview,
                'tokens' => $tokens,
                'cssVariables' => $tokenResolver->cssVariables($tokens),
                'settings' => $settings,
            ];

            if (!$themeContext->preview) {
                $this->themeContextCache[$themeContext->theme->slug] = $resolved;
            }

            return $this->themeContextCache[$cacheKey] = $resolved;
        });
    }

    public function processViewContent(string $view, string $content): string
    {
        $processed = (string)TemplateModificationEngine::getInstance()->apply($view, $content);
        if (str_contains($processed, '[')) {
            $processed = ShortcodeEngine::parse($processed);
        }
        return $processed;
    }

    public function processLayoutContent(string $layoutName, string $content): string
    {
        return (string)TemplateModificationEngine::getInstance()->apply($layoutName, $content);
    }

    public function finalize(string $html): string
    {
        $filtered = self::filterInactivePlugins($html);
        return (string)Hook::applyFilters('template.rendered.html', $filtered);
    }

    public static function filterInactivePlugins(string $html): string
    {
        if (!str_contains($html, 'data-plugin')) {
            return $html;
        }

        $filtered = (string)preg_replace_callback(
            '/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)>(.*?)<\/\1>/is',
            static function (array $matches): string {
                $plugin = (string)$matches[3];
                if (!extension_active($plugin)) {
                    return '';
                }
                return $matches[0];
            },
            $html
        );

        return (string)preg_replace_callback(
            '/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)\/?>/is',
            static function (array $matches): string {
                $plugin = (string)$matches[3];
                if (!extension_active($plugin)) {
                    return '';
                }
                return $matches[0];
            },
            $filtered
        );
    }
}
