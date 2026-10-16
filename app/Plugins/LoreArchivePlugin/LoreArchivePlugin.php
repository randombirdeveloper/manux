<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin;

use App\Core\Container;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\LoreArchivePlugin\Migrations\CreateLoreEntriesTable;
use App\Plugins\LoreArchivePlugin\Services\LoreArchiveService;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Security\XssFilter;

final class LoreArchivePlugin implements ContentBlockContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.lore.name');
    }

    public function getSlug(): string
    {
        return 'lore-archive';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.lore.author');
    }

    public function getDescription(): string
    {
        return __('plugins.lore.description');
    }

    public function register(Container $container): void
    {
        (new LoreArchivePluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        ContentBlockRegistry::getInstance()->registerBlock('lore', $this, 'lore-archive');
        ContentBlockRegistry::getInstance()->registerBlock('theory', $this, 'lore-archive');
    }

    public function attach(?Container $container = null): void
    {
        self::$attached = true;
    }

    public static function setAttached(bool $attached): void
    {
        self::$attached = $attached;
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
            CreateLoreEntriesTable::class,
        ];
    }

    public function getContentBlockTypes(): array
    {
        return ['lore', 'theory'];
    }

    public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
    {
        if (isset($attributes['id']) && is_numeric($attributes['id'])) {
            $id = (int)$attributes['id'];
            $c = function_exists('app') ? app() : new Container();
            if ($c->has(LoreArchiveService::class)) {
                $service = $c->get(LoreArchiveService::class);
                return $service->renderEntryCard($id, $userId);
            }
        }

        $title = XssFilter::escape((string)($attributes['title'] ?? (string)__('plugins.lore.title')));
        $status = XssFilter::escape((string)($attributes['status'] ?? 'proposal'));

        $statusBadge = '<span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-brand-600/20 text-brand-400 border border-brand-500/30">' . $status . '</span>';
        $meta = '<div class="flex items-center justify-between gap-2 mb-2"><div class="flex items-center gap-2"><i class="fa-solid fa-scroll text-brand-400"></i><span class="font-bold text-white">' . $title . '</span></div>' . $statusBadge . '</div>';

        return '<div class="lore-entry-card">' . $meta . '<div class="lore-entry-card__body text-sm text-dark-muted">' . $content . '</div></div>';
    }

    public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
    {
        $text = XssFilter::escape((string)__('plugins.lore.unavailable'));
        return '<div class="lore-placeholder"><span class="text-sm text-dark-muted"><i class="fa-solid fa-scroll mr-1.5"></i>' . $text . '</span></div>';
    }
}
