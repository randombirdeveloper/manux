<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\View\Components\AbstractComponent;

final class BlogPopularPostsComponent extends AbstractComponent
{
    private ?BlogStatsService $statsService;
    private ?BlogPostRepositoryInterface $postRepo;

    public function __construct(
        ?BlogStatsService $statsService = null,
        ?BlogPostRepositoryInterface $postRepo = null
    ) {
        $this->statsService = $statsService;
        $this->postRepo = $postRepo;
    }

    public function getName(): string
    {
        return 'blog_popular_posts';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'fire';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 5,
            'period' => '30d',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'string',
            'limit' => 'number',
            'period' => 'select',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $merged = $this->mergeProps($props);
        $popularPosts = $slots['popularPosts'] ?? $this->resolvePopularPosts((string)($merged['period'] ?? '30d'), (int)($merged['limit'] ?? 5));
        if (empty($popularPosts)) {
            return '';
        }

        $limit = (int)($merged['limit'] ?? 5);
        if ($limit > 0) {
            $popularPosts = array_slice($popularPosts, 0, $limit);
        }

        $title = !empty($merged['title'])
            ? (string)$merged['title']
            : (string)__('blog.slider.popular_badge');

        $out = '<div class="blog-widget blog-widget--popular">'
            . '<h3 class="blog-widget__title"><i class="fa-solid fa-fire"></i> ' . $this->sanitize($title) . '</h3>'
            . '<div class="blog-widget__popular-list">';

        foreach ($popularPosts as $pop) {
            if (!$pop instanceof \App\Plugins\BlogPlugin\Domain\Entities\BlogPost) {
                continue;
            }
            $popRev = $pop->getLiveRevision() ?? $pop->getCurrentRevision();
            if ($popRev === null) {
                continue;
            }
            $popUrl = function_exists('route') ? route('blog.show', ['slug' => $pop->getSlug()]) : '#';

            $out .= '<a href="' . $this->sanitize($popUrl) . '" class="blog-widget__pop-item">'
                . '<span class="blog-widget__pop-title">' . $this->sanitize($popRev->getTitle()) . '</span>'
                . '<span class="blog-widget__pop-meta"><i class="fa-regular fa-eye"></i> ' . (int)$pop->getViewCount() . ' &middot; ' . (int)$pop->getReadingTime() . ' ' . $this->sanitize((string)__('blog.common.min_read')) . '</span>'
                . '</a>';
        }

        $out .= '</div></div>';

        return $out;
    }

    private function resolvePopularPosts(string $period, int $limit): array
    {
        if ($this->statsService !== null) {
            return $this->statsService->getPopularPosts('default', $limit, $period);
        }
        $container = Container::getInstance();
        if ($container->has(BlogStatsService::class)) {
            return $container->get(BlogStatsService::class)->getPopularPosts('default', $limit, $period);
        }
        if ($this->postRepo !== null) {
            return $this->postRepo->getPopular('default', $limit);
        }
        if ($container->has(BlogPostRepositoryInterface::class)) {
            return $container->get(BlogPostRepositoryInterface::class)->getPopular('default', $limit);
        }
        return [];
    }
}
