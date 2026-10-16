<?php

declare(strict_types=1);

namespace App\Plugins\VersusPlugin;

use App\Core\Container;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Plugins\VersusPlugin\Migrations\CreateVersusMatchesTable;
use App\Plugins\VersusPlugin\Services\VersusMatchService;
use App\Security\XssFilter;

final class VersusPlugin implements ContentBlockContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.versus.name');
    }

    public function getSlug(): string
    {
        return 'versus';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.versus.author');
    }

    public function getDescription(): string
    {
        return __('plugins.versus.description');
    }

    public function register(Container $container): void
    {
        (new VersusPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        (new VersusPluginServiceProvider())->boot($container);
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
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
            CreateVersusMatchesTable::class,
        ];
    }

    public function getContentBlockTypes(): array
    {
        return ['versus'];
    }

    public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
    {
        if (isset($attributes['id'])) {
            $id = (int)$attributes['id'];
            $c = function_exists('app') ? app() : new Container();
            if ($c->has(VersusMatchService::class)) {
                $service = $c->get(VersusMatchService::class);
                return $service->renderMatchCard($id, $userId);
            }
        }

        $char1 = XssFilter::escape((string)($attributes['char1'] ?? 'Character A'));
        $char2 = XssFilter::escape((string)($attributes['char2'] ?? 'Character B'));
        $condition = XssFilter::escape((string)($attributes['conditions'] ?? ''));

        $conditionHtml = $condition !== '' ? '<div class="versus-card__conditions text-xs text-dark-muted my-2 text-center">' . $condition . '</div>' : '';

        return '<div class="versus-card card p-4 my-3 border border-white/10 bg-dark-card rounded-2xl"><div class="versus-card__fighters flex items-center justify-between text-center"><div class="versus-card__fighter flex-1"><span class="font-bold text-white">' . $char1 . '</span></div><div class="versus-card__vs px-3"><span class="text-rose-500 font-black italic text-lg">VS</span></div><div class="versus-card__fighter flex-1"><span class="font-bold text-white">' . $char2 . '</span></div></div>' . $conditionHtml . '<div class="versus-card__body mt-2 text-xs text-muted">' . $content . '</div></div>';
    }

    public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
    {
        $text = XssFilter::escape((string)__('plugins.versus.unavailable'));
        return '<div class="versus-placeholder card p-3 my-2 text-center text-muted"><span class="text-sm"><i class="fa-solid fa-bolt mr-1.5 opacity-50"></i>' . $text . '</span></div>';
    }
}
