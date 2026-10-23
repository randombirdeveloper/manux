<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin;

use App\Core\Container;
use App\View\Theme\ThemeHookEngine;

class DataSaverPlugin
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('data_saver.name');
    }

    public function getSlug(): string
    {
        return 'data_saver';
    }

    public function getVersion(): string
    {
        return '1.1.0';
    }

    public function getAuthor(): string
    {
        return __('data_saver.author');
    }

    public function getDescription(): string
    {
        return __('data_saver.description');
    }

    public function register(Container $container): void
    {
    }

    public function boot(Container $container): void
    {
        self::bootPlugin();
    }

    public static function bootPlugin(): void
    {
        self::$attached = true;

        \App\Events\Hook::addFilter('template.rendered.html', function (string $html): string {
            return \App\Plugins\DataSaverPlugin\Application\Services\DataSaverMediaFilter::filterHtml($html);
        });

        ThemeHookEngine::getInstance()->addHook('data_saver_head', function (): string {
            if (!self::$attached) {
                return '';
            }

            $scriptUrl = '/assets/js/data-saver.js';
            $isModule = false;
            $manifestPath = \App\Core\Path::themes('default/manifest.json');
            if (file_exists($manifestPath) && !is_dir($manifestPath)) {
                $manifest = json_decode((string)file_get_contents($manifestPath), true);
                if (is_array($manifest)) {
                    foreach ($manifest as $key => $entry) {
                        if (str_contains($key, 'data-saver.js') && isset($entry['file'])) {
                            $scriptUrl = '/build/' . $entry['file'];
                            $isModule = true;
                            break;
                        }
                    }
                }
            }

            $i18n = [
                'level_off' => (string)__('data_saver.level_off'),
                'level_low' => (string)__('data_saver.level_low'),
                'level_medium' => (string)__('data_saver.level_medium'),
                'level_high' => (string)__('data_saver.level_high'),
                'level_auto' => (string)__('data_saver.level_auto'),
                'image_load_tooltip' => (string)__('data_saver.image_load_tooltip'),
                'media_label' => (string)__('data_saver.media_label'),
                'offline_storage_full' => (string)__('data_saver.offline_storage_full'),
                'offline_saved_success' => (string)__('data_saver.offline_saved_success'),
                'offline_save_error' => (string)__('data_saver.offline_save_error'),
            ];
            $encodedI18n = json_encode($i18n, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
            $moduleAttr = ($isModule || str_starts_with($scriptUrl, '/build/')) ? ' type="module"' : '';
            $nonce = (function_exists('app') && app()->has(\App\Http\Security\CspNonceProvider::class))
                ? app(\App\Http\Security\CspNonceProvider::class)->getNonce()
                : '';
            $nonceAttr = $nonce !== '' ? ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') . '"' : '';
            return '<script' . $nonceAttr . '>window.DataSaverI18n=' . ($encodedI18n !== false ? $encodedI18n : '{}') . ';</script>' .
                '<script' . $nonceAttr . $moduleAttr . ' src="' . htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8') . '" defer></script>';
        });

        ThemeHookEngine::getInstance()->addHook('thread_actions_offline', function (mixed $thread = null): string {
            if (!self::$attached || !is_object($thread) || empty($thread->id)) {
                return '';
            }

            $id = (int)$thread->id;
            $label = htmlspecialchars((string)__('data_saver.save_offline'), ENT_QUOTES, 'UTF-8');

            return '<button type="button" class="btn btn--outline btn--xs btn-save-offline-thread" data-thread-id="' . $id . '" aria-label="' . $label . '">' .
                '<i class="fa-solid fa-cloud-arrow-down mr-1"></i><span>' . $label . '</span>' .
                '</button>';
        });
    }

    public function detach(): void
    {
        self::$attached = false;
    }

    public static function isAttached(): bool
    {
        return self::$attached;
    }

    public function getMigrations(): array
    {
        return [];
    }
}
