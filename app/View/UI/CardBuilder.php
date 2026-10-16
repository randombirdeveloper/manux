<?php

declare(strict_types=1);

namespace App\View\UI;

use App\Core\FileLoader;

final class CardBuilder
{
    private string $title = '';
    private string $subtitle = '';
    private ?string $icon = null;
    private string $iconColor = 'text-brand-400';
    private string $headerBadge = '';
    private string $bodyHtml = '';
    private string $footerHtml = '';
    private string $extraClass = '';

    public static function create(string $title = ''): self
    {
        $instance = new self();
        $instance->title = $title;
        return $instance;
    }

    public function subtitle(string $subtitle): self
    {
        $this->subtitle = $subtitle;
        return $this;
    }

    public function icon(string $icon, string $colorClass = 'text-brand-400'): self
    {
        $this->icon = $icon;
        $this->iconColor = $colorClass;
        return $this;
    }

    public function headerBadge(string $badgeHtml): self
    {
        $this->headerBadge = $badgeHtml;
        return $this;
    }

    public function body(string $bodyHtml): self
    {
        $this->bodyHtml = $bodyHtml;
        return $this;
    }

    public function footer(string $footerHtml): self
    {
        $this->footerHtml = $footerHtml;
        return $this;
    }

    public function extraClass(string $class): self
    {
        $this->extraClass = trim($this->extraClass . ' ' . $class);
        return $this;
    }

    public function render(): string
    {
        return trim(FileLoader::capture('theme.default.ui.card', [
            'title' => $this->title,
            'subtitle' => $this->subtitle,
            'icon' => $this->icon,
            'iconColor' => $this->iconColor,
            'headerBadge' => $this->headerBadge,
            'bodyHtml' => $this->bodyHtml,
            'footerHtml' => $this->footerHtml,
            'extraClass' => $this->extraClass,
        ]));
    }

    public static function stat(
        string $title,
        string|int $value,
        string $icon,
        string $trend = '',
        string $trendType = 'neutral',
        string $valueColorClass = 'text-white'
    ): string {
        return render_stat_card($title, $value, $icon, $trend, $trendType, $valueColorClass);
    }

    public static function unfurl(array $metadata): string
    {
        return trim(FileLoader::capture('theme.default.ui.unfurl_card', [
            'url' => (string)($metadata['url'] ?? ''),
            'title' => (string)($metadata['title'] ?? ''),
            'description' => (string)($metadata['description'] ?? ''),
            'siteName' => (string)($metadata['site_name'] ?? ''),
            'imageUrl' => (string)($metadata['image_url'] ?? ''),
        ]));
    }

    public static function customFieldsBar(array $items): string
    {
        if (empty($items)) {
            return '';
        }

        return trim(FileLoader::capture('theme.default.ui.custom_fields_card', [
            'items' => $items,
        ]));
    }
}
