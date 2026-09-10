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
            $iconHtml = "<span class='text-lg leading-none'>" . htmlspecialchars($catIcon) . "</span>";
        }

        $html = "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-6 shadow-xl mb-6 w-full'>
            <div class='flex items-center justify-between flex-wrap gap-4'>
                <div class='flex items-center gap-4 min-w-0'>
                    <div class='w-12 h-12 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-xl shrink-0'>
                        {$iconHtml}
                    </div>
                    <div class='min-w-0'>
                        <h1 class='text-2xl font-bold text-white tracking-tight m-0 truncate'>{$catName}</h1>";

        if (!empty($p['show_description']) && $catDesc !== '') {
            $html .= "<p class='text-sm text-dark-muted mt-1 mb-0'>{$catDesc}</p>";
        }

        $html .= "</div></div>";

        if (!empty($p['show_actions']) && $canCreate) {
            $btnText = (string)__('threads.create_title');
            $html .= "<div class='shrink-0'>
                <a href='" . htmlspecialchars($createUrl) . "' class='btn btn--primary inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl'>
                    <i class='fa-solid fa-plus text-xs'></i>
                    <span>" . htmlspecialchars($btnText) . "</span>
                </a>
            </div>";
        }

        $html .= "</div></div>";

        return $html;
    }
}
