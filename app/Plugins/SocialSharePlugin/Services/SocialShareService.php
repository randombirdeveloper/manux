<?php

declare(strict_types=1);

namespace App\Plugins\SocialSharePlugin\Services;

use App\I18n\Translator;

final class SocialShareService
{
    private static array $enabledPlatforms = [
        'whatsapp',
        'twitter',
        'telegram',
        'facebook',
        'linkedin',
        'reddit',
        'email',
        'copy_link',
    ];

    private ?Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
    }

    public static function setEnabledPlatforms(array $platforms): void
    {
        self::$enabledPlatforms = array_values(array_intersect($platforms, array_keys(self::getAllPlatforms())));
    }

    public static function getEnabledPlatforms(): array
    {
        return self::$enabledPlatforms;
    }

    public static function getAllPlatforms(): array
    {
        return [
            'whatsapp' => [
                'name_key' => 'share.whatsapp',
                'fallback_name' => 'WhatsApp',
                'icon' => 'fa-brands fa-whatsapp',
                'color' => '#25D366',
                'url_pattern' => 'https://api.whatsapp.com/send?text={title}%20{url}',
                'is_action' => false,
            ],
            'twitter' => [
                'name_key' => 'share.twitter',
                'fallback_name' => 'X (Twitter)',
                'icon' => 'fa-brands fa-x-twitter',
                'color' => '#0f1419',
                'url_pattern' => 'https://twitter.com/intent/tweet?url={url}&text={title}',
                'is_action' => false,
            ],
            'telegram' => [
                'name_key' => 'share.telegram',
                'fallback_name' => 'Telegram',
                'icon' => 'fa-brands fa-telegram',
                'color' => '#24A1DE',
                'url_pattern' => 'https://t.me/share/url?url={url}&text={title}',
                'is_action' => false,
            ],
            'facebook' => [
                'name_key' => 'share.facebook',
                'fallback_name' => 'Facebook',
                'icon' => 'fa-brands fa-facebook-f',
                'color' => '#1877F2',
                'url_pattern' => 'https://www.facebook.com/sharer/sharer.php?u={url}',
                'is_action' => false,
            ],
            'linkedin' => [
                'name_key' => 'share.linkedin',
                'fallback_name' => 'LinkedIn',
                'icon' => 'fa-brands fa-linkedin-in',
                'color' => '#0A66C2',
                'url_pattern' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}',
                'is_action' => false,
            ],
            'reddit' => [
                'name_key' => 'share.reddit',
                'fallback_name' => 'Reddit',
                'icon' => 'fa-brands fa-reddit-alien',
                'color' => '#FF4500',
                'url_pattern' => 'https://reddit.com/submit?url={url}&title={title}',
                'is_action' => false,
            ],
            'email' => [
                'name_key' => 'share.email',
                'fallback_name' => 'E-posta',
                'icon' => 'fa-solid fa-envelope',
                'color' => '#EA4335',
                'url_pattern' => 'mailto:?subject={title}&body={url}',
                'is_action' => false,
            ],
            'copy_link' => [
                'name_key' => 'share.copy_link',
                'fallback_name' => 'Bağlantıyı Kopyala',
                'icon' => 'fa-solid fa-link',
                'color' => 'var(--color-primary)',
                'url_pattern' => '',
                'is_action' => true,
            ],
        ];
    }

    public function buildShareUrl(string $platformKey, string $targetUrl, string $title): string
    {
        $all = self::getAllPlatforms();
        if (!isset($all[$platformKey])) {
            return '';
        }

        $pattern = $all[$platformKey]['url_pattern'];
        if ($pattern === '') {
            return '';
        }

        $encodedUrl = rawurlencode($targetUrl);
        $encodedTitle = rawurlencode($title);

        return str_replace(['{url}', '{title}'], [$encodedUrl, $encodedTitle], $pattern);
    }

    public function getShareItems(string $targetUrl, string $title): array
    {
        $all = self::getAllPlatforms();
        $items = [];

        foreach (self::$enabledPlatforms as $key) {
            if (!isset($all[$key])) {
                continue;
            }

            $meta = $all[$key];
            $name = $this->translate((string)$meta['name_key'], (string)$meta['fallback_name']);
            $shareUrl = $meta['is_action'] ? '' : $this->buildShareUrl($key, $targetUrl, $title);

            $items[] = [
                'key' => $key,
                'name' => $name,
                'icon' => $meta['icon'],
                'color' => $meta['color'],
                'url' => $shareUrl,
                'is_action' => $meta['is_action'],
            ];
        }

        return $items;
    }

    public function renderDropdown(string $targetUrl, string $title): string
    {
        $items = $this->getShareItems($targetUrl, $title);
        if (empty($items)) {
            return '';
        }

        $dropdownTitle = $this->translate('share.title', 'Konuyu Paylaş');
        $copiedMsg = $this->translate('share.link_copied', 'Bağlantı panoya kopyalandı!');
        $safeUrl = htmlspecialchars($targetUrl, ENT_QUOTES, 'UTF-8');

        $html = "<div class='thread-share-dropdown' id='thread-share-dropdown' role='menu' aria-label='{$dropdownTitle}' hidden>";
        $html .= "<div class='thread-share-dropdown__header'>";
        $html .= "<span class='thread-share-dropdown__title'><i class='fa-solid fa-share-nodes mr-1.5 text-primary'></i>{$dropdownTitle}</span>";
        $html .= "</div>";
        $html .= "<div class='thread-share-dropdown__list'>";

        foreach ($items as $item) {
            $safeName = htmlspecialchars((string)$item['name'], ENT_QUOTES, 'UTF-8');
            $icon = htmlspecialchars((string)$item['icon'], ENT_QUOTES, 'UTF-8');
            $platformKey = htmlspecialchars((string)$item['key'], ENT_QUOTES, 'UTF-8');

            if ($item['is_action']) {
                $html .= "<button type='button' class='thread-share-dropdown__item thread-share-dropdown__item--action' data-action='copy-share-url' data-url='{$safeUrl}' data-copied-msg='{$copiedMsg}' role='menuitem'>";
                $html .= "<span class='thread-share-dropdown__icon-wrap' data-platform='{$platformKey}'><i class='{$icon}'></i></span>";
                $html .= "<span class='thread-share-dropdown__label'>{$safeName}</span>";
                $html .= "<i class='fa-regular fa-copy text-xs text-muted ml-auto'></i>";
                $html .= "</button>";
            } else {
                $safeShareUrl = htmlspecialchars((string)$item['url'], ENT_QUOTES, 'UTF-8');
                $html .= "<a href='{$safeShareUrl}' target='_blank' rel='noopener noreferrer' class='thread-share-dropdown__item' role='menuitem'>";
                $html .= "<span class='thread-share-dropdown__icon-wrap' data-platform='{$platformKey}'><i class='{$icon}'></i></span>";
                $html .= "<span class='thread-share-dropdown__label'>{$safeName}</span>";
                $html .= "<i class='fa-solid fa-arrow-up-right-from-square text-[10px] text-muted ml-auto'></i>";
                $html .= "</a>";
            }
        }

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    private function translate(string $key, string $default): string
    {
        if ($this->translator !== null) {
            $val = $this->translator->trans($key);
            if ($val !== '' && $val !== $key) {
                return $val;
            }
        }
        if (function_exists('__')) {
            $val = (string)__($key);
            if ($val !== '' && $val !== $key) {
                return $val;
            }
        }
        return $default;
    }
}
