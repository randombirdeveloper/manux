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
            'show_actions' => true,
            'show_description' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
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
        $catName = $this->sanitize(is_object($cat) ? (string)($cat->name ?? '') : (string)($cat['name'] ?? ''));
        $catDesc = $this->sanitize(is_object($cat) ? (string)($cat->description ?? '') : (string)($cat['description'] ?? ''));
        $catIcon = trim((string)(is_object($cat) ? ($cat->icon ?? 'fa-folder-open') : ($cat['icon'] ?? 'fa-folder-open')));
        if ($catIcon === '') {
            $catIcon = 'fa-folder-open';
        }

        $canCreate = array_key_exists('can_create_thread', $slots)
            ? !empty($slots['can_create_thread'])
            : ((current_user_id() ?? 0) > 0);

        $createUrl = function_exists('route')
            ? route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : '')
            : '/threads/create' . ($catId > 0 ? '?category_id=' . $catId : '');

        $iconHtml = '';
        if (str_starts_with($catIcon, 'http://') || str_starts_with($catIcon, 'https://') || str_starts_with($catIcon, '/')) {
            $iconHtml = "<img src='" . htmlspecialchars($catIcon) . "' alt='{$catName}' class='w-7 h-7 object-contain' />";
        } elseif (is_fa_icon($catIcon) || preg_match('/^fa[srbld]?\s|fa-/', $catIcon)) {
            $faClass = normalize_fa_icon($catIcon, 'fa-folder-open');
            $iconHtml = "<i class='" . htmlspecialchars($faClass) . "'></i>";
        } else {
            $iconHtml = "<i class='fa-solid fa-folder-open'></i>";
        }

        $html = "<div class='forum-card category-header-card w-full'>
            <div class='category-header__content'>
                <div class='category-header__left'>
                    <div class='category-header__icon-box'>
                        {$iconHtml}
                    </div>
                    <div class='category-header__meta'>
                        <h1 class='category-header__title'>{$catName}</h1>";

        if (!empty($p['show_description']) && $catDesc !== '') {
            $html .= "<p class='category-header__desc'>{$catDesc}</p>";
        }

        $html .= "</div></div>";

        if (!empty($p['show_actions']) && $canCreate) {
            $btnText = (string)__('threads.create_title');
            $html .= "<div class='category-header__right'>
                <a href='" . htmlspecialchars($createUrl) . "' class='btn btn--primary category-header__action'>
                    <i class='fa-solid fa-plus mr-1'></i>
                    <span>" . htmlspecialchars($btnText) . "</span>
                </a>
            </div>";
        }

        $html .= "</div></div>";

        return $html;
    }
}
