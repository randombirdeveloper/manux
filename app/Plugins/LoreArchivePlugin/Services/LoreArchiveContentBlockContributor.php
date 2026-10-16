<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Services;

use App\Core\Container;
use App\Plugins\Contracts\ContentBlockContributorInterface;
use App\Security\XssFilter;

final class LoreArchiveContentBlockContributor implements ContentBlockContributorInterface
{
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
