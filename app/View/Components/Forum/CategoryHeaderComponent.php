<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class CategoryHeaderComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'category-header';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'folder';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'subtitle' => '',
            'button_text' => '',
            'show_actions' => true,
            'show_description' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'subtitle' => 'textarea',
            'button_text' => 'text',
            'show_actions' => 'boolean',
            'show_description' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $cat = $slots['category'] ?? null;
        if ($cat === null) {
            return '';
        }

        $p = $this->mergeProps($props);
        $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $rawName = is_object($cat) ? ($cat->name ?? '') : ($cat['name'] ?? '');
        $rawDesc = is_object($cat) ? ($cat->description ?? '') : ($cat['description'] ?? '');
        $catName = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $this->sanitize(localized_value($rawName));
        $catDesc = !empty($p['subtitle']) ? $this->sanitize((string)$p['subtitle']) : $this->sanitize(localized_value($rawDesc));
        $catIcon = trim((string)(is_object($cat) ? ($cat->icon ?? 'fa-folder-open') : ($cat['icon'] ?? 'fa-folder-open')));
        $catImage = trim((string)(is_object($cat) ? ($cat->image ?? '') : ($cat['image'] ?? '')));
        $catBannerImage = trim((string)(is_object($cat) ? ($cat->banner_image ?? '') : ($cat['banner_image'] ?? '')));
        if ($catIcon === '') {
            $catIcon = 'fa-folder-open';
        }

        $canCreate = array_key_exists('can_create_thread', $slots)
            ? !empty($slots['can_create_thread'])
            : ((current_user_id() ?? 0) > 0);

        $createUrl = route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : '');

        $fallbackIconClass = is_fa_icon($catIcon) || preg_match('/^fa[srbld]?\s|fa-/', $catIcon)
            ? sanitize(normalize_fa_icon($catIcon, 'fa-folder-open'))
            : 'fa-solid fa-folder-open';

        $iconMode = 'fa';
        $faClass = $fallbackIconClass;
        if ($catImage !== '') {
            $iconMode = 'thumbnail';
        } elseif (str_starts_with($catIcon, 'http://') || str_starts_with($catIcon, 'https://') || str_starts_with($catIcon, '/')) {
            $iconMode = 'url';
        }

        $btnText = !empty($p['button_text']) ? (string)$p['button_text'] : (string)__('threads.create_title');

        return $this->renderView('theme.default.block.forum.category_header', [
            'bannerClass' => $catBannerImage !== '' ? ' category-header-card--with-banner' : '',
            'catBannerImage' => $catBannerImage !== '' ? sanitize($catBannerImage) : '',
            'iconMode' => $iconMode,
            'catImage' => $catImage !== '' ? sanitize($catImage) : '',
            'catIconUrl' => sanitize($catIcon),
            'fallbackIconClass' => $fallbackIconClass,
            'faClass' => $faClass,
            'catName' => $catName,
            'showDescription' => !empty($p['show_description']),
            'catDesc' => $catDesc,
            'showCreateAction' => (!empty($p['show_actions']) && $canCreate),
            'createUrl' => sanitize($createUrl),
            'btnText' => sanitize($btnText),
        ]);
    }
}
