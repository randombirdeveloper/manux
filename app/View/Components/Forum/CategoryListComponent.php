<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class CategoryListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'category-list';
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
            'title' => __('components.navbar.categories'),
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize($p['title']);
        $categories = $slots['categories'] ?? [];

        $html = "<div class='card mb-6'>
            <h2 class='text-2xl mb-4'>{$title}</h2>
            <div class='grid grid--cols-2 gap--md'>";

        foreach ($categories as $cat) {
            $catName = $this->sanitize($cat->name ?? '');
            $catSlug = $this->sanitize($cat->slug ?? '');
            $desc = $this->sanitize($cat->description ?? '');

            $catUrl = url('/c/' . $catSlug);

            $html .= "<div class='card card--hoverable card--glass p-4'>
                <h3 class='text-lg mb-1'>
                    <a href='{$catUrl}' class='text-primary'>{$catName}</a>
                </h3>
                <p class='text-xs text-muted mb-0'>{$desc}</p>
            </div>";
        }

        $html .= "</div></div>";
        return $html;
    }
}

