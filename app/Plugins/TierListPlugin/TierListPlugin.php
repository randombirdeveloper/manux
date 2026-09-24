<?php

declare(strict_types=1);

namespace App\Plugins\TierListPlugin;

use App\Core\Container;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierListService;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\PluginInterface;
use App\Plugins\Registry\ContentBlockRegistry;
use App\Security\XssFilter;

final class TierListPlugin implements PluginInterface, ContentBlockContributorInterface
{
    private static bool $attached = false;

    public function getName(): string
    {
        return __('plugins.tierlist.name');
    }

    public function getSlug(): string
    {
        return 'tierlist';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getAuthor(): string
    {
        return __('plugins.tierlist.author');
    }

    public function getDescription(): string
    {
        return __('plugins.tierlist.description');
    }

    public function register(Container $container): void
    {
        (new TierListPluginServiceProvider())->register($container);
    }

    public function boot(Container $container): void
    {
        self::$attached = true;
        ContentBlockRegistry::getInstance()->registerBlock('tierlist', $this, 'tierlist');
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
        return [];
    }

    public function getContentBlockTypes(): array
    {
        return ['tierlist'];
    }

    public function renderContentBlock(string $type, array $attributes, string $content, ?int $userId = null): string
    {
        $id = isset($attributes['id']) ? (int)$attributes['id'] : null;

        if ($id !== null && $id > 0) {
            $c = function_exists('app') ? app() : new Container();
            if ($c->has(MediaTierListRepositoryInterface::class)) {
                try {
                    $repo = $c->get(MediaTierListRepositoryInterface::class);
                    $tierList = $repo->findById($id);
                    if ($tierList !== null) {
                        if ($tierList->getVisibility() === MediaVisibility::PRIVATE && ($userId === null || $userId !== $tierList->getUserId())) {
                            return '<div class="tierlist-private card p-4 my-3 text-center border border-amber-500/20 bg-amber-500/5 rounded-xl text-xs text-amber-300"><i class="fa-solid fa-lock mr-2 text-amber-400"></i>' . XssFilter::escape((string)__('plugins.tierlist.private_notice')) . '</div>';
                        }

                        $title = XssFilter::escape($tierList->getTitle());
                        $tiersData = $tierList->getTiers();
                        $rows = (array)($tiersData['rows'] ?? []);

                        $rowsHtml = '';
                        foreach ($rows as $row) {
                            $labelKey = (string)($row['label'] ?? '');
                            $label = str_starts_with($labelKey, 'media.') || str_starts_with($labelKey, 'plugins.')
                                ? (string)__($labelKey)
                                : (string)($row['id'] ?? 'Tier');
                            $safeLabel = XssFilter::escape(strtoupper($label));
                            $color = XssFilter::escape((string)($row['color'] ?? '#ff7f7f'));
                            $items = (array)($row['items'] ?? []);

                            $itemsHtml = '';
                            if (!empty($items)) {
                                foreach ($items as $item) {
                                    $itemTitle = XssFilter::escape((string)($item['title'] ?? ($item['name'] ?? 'Item')));
                                    $itemImg = !empty($item['image']) ? '<img src="' . XssFilter::escape((string)$item['image']) . '" alt="' . $itemTitle . '" class="w-12 h-16 object-cover rounded-lg shadow">' : '<div class="w-12 h-16 bg-dark-bg/80 flex items-center justify-center text-xs font-semibold rounded-lg text-white/70 text-center p-1">' . $itemTitle . '</div>';
                                    $itemsHtml .= '<div class="tier-item" title="' . $itemTitle . '">' . $itemImg . '</div>';
                                }
                            } else {
                                $itemsHtml = '<span class="text-xs text-muted italic my-auto pl-2">' . XssFilter::escape((string)__('plugins.tierlist.empty_tier')) . '</span>';
                            }

                            $rowsHtml .= '<div class="tier-row flex min-h-[72px] bg-dark-bg/60 border border-white/5 rounded-xl overflow-hidden mb-2">'
                                . '<div class="tier-label w-20 shrink-0 flex items-center justify-center font-black text-black text-lg select-none" style="background-color: ' . $color . '">' . $safeLabel . '</div>'
                                . '<div class="tier-items flex-1 flex flex-wrap gap-2 p-2 items-center">' . $itemsHtml . '</div>'
                                . '</div>';
                        }

                        return '<div class="tierlist-embed-card card p-4 my-4 border border-white/10 bg-dark-card rounded-2xl shadow-lg" data-tierlist-id="' . $id . '">'
                            . '<div class="tierlist-embed-card__header flex items-center justify-between mb-3">'
                            . '<div class="flex items-center gap-2"><i class="fa-solid fa-layer-group text-primary"></i><span class="font-bold text-white text-sm">' . $title . '</span></div>'
                            . '</div>'
                            . '<div class="tierlist-embed-card__rows">' . $rowsHtml . '</div>'
                            . '</div>';
                    }
                } catch (\Throwable $e) {
                    unset($e);
                }
            }
        }

        $idStr = XssFilter::escape((string)($attributes['id'] ?? ''));
        $title = XssFilter::escape((string)($attributes['title'] ?? (string)__('plugins.tierlist.title')));
        return '<div class="tierlist-embed-card card p-4 my-3 border border-white/10 bg-dark-card rounded-2xl" data-tierlist-id="' . $idStr . '"><div class="tierlist-embed-card__header flex items-center gap-2 mb-2"><i class="fa-solid fa-layer-group text-primary"></i><span class="font-bold text-white text-sm">' . $title . '</span></div><div class="tierlist-embed-card__body text-xs text-muted">' . $content . '</div></div>';
    }

    public function renderContentBlockPlaceholder(string $type, array $attributes = []): string
    {
        $text = XssFilter::escape((string)__('plugins.tierlist.unavailable'));
        return '<div class="tierlist-placeholder card p-3 my-2 text-center text-muted"><span class="text-sm"><i class="fa-solid fa-layer-group mr-1.5 opacity-50"></i>' . $text . '</span></div>';
    }
}
