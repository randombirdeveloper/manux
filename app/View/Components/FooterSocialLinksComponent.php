<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Application\Admin\Social\SocialLinkService;
use App\Settings\SettingsSchemaManager;

class FooterSocialLinksComponent extends AbstractComponent
{
    private ?SocialLinkService $socialService;

    public function __construct(?SocialLinkService $socialService = null)
    {
        $this->socialService = $socialService;
    }

    private function getSocialService(): SocialLinkService
    {
        if ($this->socialService !== null) {
            return $this->socialService;
        }

        if (function_exists('app') && app()->has(SocialLinkService::class)) {
            $service = app(SocialLinkService::class);
            if ($service instanceof SocialLinkService) {
                $this->socialService = $service;
                return $this->socialService;
            }
        }

        $settingsManager = function_exists('app') && app()->has(SettingsSchemaManager::class)
            ? app(SettingsSchemaManager::class)
            : new SettingsSchemaManager();
        $this->socialService = new SocialLinkService($settingsManager instanceof SettingsSchemaManager ? $settingsManager : new SettingsSchemaManager());
        return $this->socialService;
    }

    public function getName(): string
    {
        return 'footer-social-links';
    }

    public function getCategory(): string
    {
        return 'footer';
    }

    public function getIcon(): string
    {
        return 'fa-share-nodes';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_icons' => true,
            'icon_size' => 'md',
            'links_order' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_icons' => 'boolean',
            'icon_size' => 'select:sm,md,lg',
            'links_order' => 'sortable-list',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        if (empty($p['show_icons'])) {
            return '';
        }

        $links = $this->getSocialService()->getLinks();
        $links = array_values(array_filter($links, static fn (array $l): bool => !empty($l['is_active']) && !empty($l['url'])));

        $customOrder = (array)($p['links_order'] ?? []);
        if (!empty($customOrder)) {
            $orderMap = [];
            foreach ($customOrder as $idx => $idOrPlatform) {
                $orderMap[(string)$idOrPlatform] = (int)$idx;
            }

            usort($links, static function (array $a, array $b) use ($orderMap): int {
                $posA = $orderMap[$a['id']] ?? ($orderMap[$a['platform']] ?? 999);
                $posB = $orderMap[$b['id']] ?? ($orderMap[$b['platform']] ?? 999);
                return $posA <=> $posB;
            });
        }

        if (empty($links)) {
            return '';
        }

        $sizeClass = match ((string)($p['icon_size'] ?? 'md')) {
            'sm' => 'w-7 h-7 text-xs',
            'lg' => 'w-10 h-10 text-base',
            default => 'w-8 h-8 text-sm',
        };

        $html = "<div class='footer-social-links flex items-center justify-center gap-2 my-2' data-component='footer-social-links'>";
        foreach ($links as $link) {
            $url = $this->sanitize((string)$link['url']);
            $icon = $this->sanitize((string)($link['icon'] ?? 'fa-globe'));
            $label = $this->sanitize((string)($link['label'] ?? $link['platform']));
            $html .= "<a href='{$url}' target='_blank' rel='noopener noreferrer' aria-label='{$label}' class='inline-flex items-center justify-center rounded-lg bg-surface-alt hover:bg-surface border border-border text-text-muted hover:text-text-main transition-colors {$sizeClass}'><i class='{$icon}'></i></a>";
        }
        $html .= "</div>";

        return $html;
    }
}
