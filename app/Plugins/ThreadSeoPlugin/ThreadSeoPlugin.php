<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin;

use App\Core\Container;
use App\Plugins\PluginInterface;
use App\Plugins\ThreadSeoPlugin\Services\ThreadSeoService;
use App\View\Theme\ThemeHookEngine;

class ThreadSeoPlugin implements PluginInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.thread_seo.name');
    }

    public function getSlug(): string
    {
        return 'thread_seo';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.thread_seo.author');
    }

    public function getDescription(): string
    {
        return __('plugins.thread_seo.description');
    }

    public function register(Container $container): void
    {
        $container->singleton(ThreadSeoService::class, function () use ($container) {
            $conn = $container->has(\App\Database\Connection::class) ? $container->get(\App\Database\Connection::class) : null;
            return new ThreadSeoService($conn);
        });
    }

    public function boot(Container $container): void
    {
        self::$attached = true;

        $service = $container->has(ThreadSeoService::class)
            ? $container->get(ThreadSeoService::class)
            : new ThreadSeoService();

        ThemeHookEngine::getInstance()->addHook('thread_head_seo', function (mixed $thread = null) use ($service): string {
            if (!self::$attached || $thread === null) {
                return '';
            }
            $threadId = is_array($thread) ? (int)($thread['id'] ?? 0) : (is_object($thread) && isset($thread->id) ? (int)$thread->id : (int)$thread);
            if ($threadId <= 0) {
                return '';
            }
            return $service->renderHeadMeta($threadId);
        });

        ThemeHookEngine::getInstance()->addHook('thread_form_seo', function (mixed $threadId = null) use ($service): string {
            if (!self::$attached) {
                return '';
            }
            $id = $threadId !== null ? (int)$threadId : null;
            return $service->renderFormFields($id);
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
        return [
            \App\Plugins\ThreadSeoPlugin\Migrations\CreateThreadSeoMetadataTable::class,
        ];
    }
}
