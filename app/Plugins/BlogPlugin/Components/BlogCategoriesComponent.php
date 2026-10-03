<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use App\View\Components\AbstractComponent;

final class BlogCategoriesComponent extends AbstractComponent
{
    private ?BlogCategoryRepositoryInterface $categoryRepo;

    public function __construct(?BlogCategoryRepositoryInterface $categoryRepo = null)
    {
        $this->categoryRepo = $categoryRepo;
    }

    public function getName(): string
    {
        return 'blog_categories';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'folder-open';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 0,
            'show_count' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'string',
            'limit' => 'number',
            'show_count' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $merged = $this->mergeProps($props);
        $categories = $slots['categories'] ?? $this->resolveCategories();
        if (empty($categories)) {
            return '';
        }

        $limit = (int)($merged['limit'] ?? 0);
        if ($limit > 0) {
            $categories = array_slice($categories, 0, $limit);
        }

        $activeCategory = $slots['activeCategory'] ?? null;
        $activeCatId = $activeCategory !== null ? (int)$activeCategory->getId() : null;

        $title = !empty($merged['title'])
            ? (string)$merged['title']
            : (string)__('blog.common.categories');
        $showCount = !empty($merged['show_count']);

        $out = '<div class="blog-widget blog-widget--categories">'
            . '<h3 class="blog-widget__title"><i class="fa-solid fa-folder-open"></i> ' . $this->sanitize($title) . '</h3>'
            . '<ul class="blog-widget__categories" role="list">';

        foreach ($categories as $cat) {
            $catId = (int)$cat->getId();
            $isActive = $activeCatId !== null && $activeCatId === $catId;
            $activeClass = $isActive ? ' is-active' : '';
            $url = function_exists('route') ? route('blog.category', ['slug' => $cat->getSlug()]) : '#';

            $out .= '<li class="blog-widget__cat-item">'
                . '<a href="' . $this->sanitize($url) . '" class="blog-widget__cat-link' . $activeClass . '">'
                . '<span class="blog-widget__cat-dot" style="background-color: ' . $this->sanitize($cat->getColor()) . ';"></span>'
                . '<span class="blog-widget__cat-name">' . $this->sanitize($cat->getName()) . '</span>';

            if ($showCount) {
                $out .= '<span class="blog-widget__cat-count">' . (int)$cat->getPostCount() . '</span>';
            }

            $out .= '</a></li>';
        }

        $out .= '</ul></div>';

        return $out;
    }

    private function resolveCategories(): array
    {
        if ($this->categoryRepo !== null) {
            return $this->categoryRepo->all();
        }
        $container = Container::getInstance();
        if ($container->has(BlogCategoryRepositoryInterface::class)) {
            return $container->get(BlogCategoryRepositoryInterface::class)->all();
        }
        return [];
    }
}
