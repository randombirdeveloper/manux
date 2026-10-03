<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use App\View\Components\AbstractComponent;

final class BlogTagsComponent extends AbstractComponent
{
    private ?BlogTagRepositoryInterface $tagRepo;

    public function __construct(?BlogTagRepositoryInterface $tagRepo = null)
    {
        $this->tagRepo = $tagRepo;
    }

    public function getName(): string
    {
        return 'blog_tags';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'tags';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 0,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'string',
            'limit' => 'number',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $merged = $this->mergeProps($props);
        $tags = $slots['tags'] ?? $this->resolveTags();
        if (empty($tags)) {
            return '';
        }

        $limit = (int)($merged['limit'] ?? 0);
        if ($limit > 0) {
            $tags = array_slice($tags, 0, $limit);
        }

        $activeTag = $slots['activeTag'] ?? null;
        $activeTagId = $activeTag !== null ? (int)$activeTag->getId() : null;

        $title = !empty($merged['title'])
            ? (string)$merged['title']
            : (string)__('blog.common.tags');

        $out = '<div class="blog-widget blog-widget--tags">'
            . '<h3 class="blog-widget__title"><i class="fa-solid fa-tags"></i> ' . $this->sanitize($title) . '</h3>'
            . '<div class="blog-widget__tags">';

        foreach ($tags as $tag) {
            $tagId = (int)$tag->getId();
            $isActive = $activeTagId !== null && $activeTagId === $tagId;
            $activeClass = $isActive ? ' is-active' : '';
            $styleVal = is_object($tag->getStyle()) ? $tag->getStyle()->value : (string)$tag->getStyle();
            $url = function_exists('route') ? route('blog.tag', ['slug' => $tag->getSlug()]) : '#';

            $out .= '<a href="' . $this->sanitize($url) . '" class="blog-tag blog-tag--' . $this->sanitize($styleVal) . $activeClass . '" style="--tag-color: ' . $this->sanitize($tag->getColor()) . ';">'
                . '#' . $this->sanitize($tag->getName())
                . '</a>';
        }

        $out .= '</div></div>';

        return $out;
    }

    private function resolveTags(): array
    {
        if ($this->tagRepo !== null) {
            return $this->tagRepo->all();
        }
        $container = Container::getInstance();
        if ($container->has(BlogTagRepositoryInterface::class)) {
            return $container->get(BlogTagRepositoryInterface::class)->all();
        }
        return [];
    }
}
