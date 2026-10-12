<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Core\Container;
use App\Plugins\BlogPlugin\Application\Services\BlogSettingsService;
use App\Plugins\BlogPlugin\Application\Services\BlogStatsService;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\View\Components\AbstractComponent;

final class BlogSliderComponent extends AbstractComponent
{
    private ?BlogStatsService $statsService;
    private ?BlogSettingsService $settingsService;

    public function __construct(
        ?BlogStatsService $statsService = null,
        ?BlogSettingsService $settingsService = null
    ) {
        $this->statsService = $statsService;
        $this->settingsService = $settingsService;
    }

    public function getName(): string
    {
        return 'blog_slider';
    }

    public function getCategory(): string
    {
        return 'blog';
    }

    public function getIcon(): string
    {
        return 'images';
    }

    public function getDefaultProps(): array
    {
        return [
            'enabled' => true,
            'period' => '30d',
            'limit' => 5,
            'autoplay' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'enabled' => 'toggle',
            'period' => 'select:7d,30d,all',
            'limit' => 'number',
            'autoplay' => 'toggle',
        ];
    }

    public function getPropsSchema(): array
    {
        return [
            'enabled' => [
                'type' => 'boolean',
                'label' => 'blog.page_builder.prop_enabled',
                'default' => true,
            ],
            'period' => [
                'type' => 'select',
                'label' => 'blog.page_builder.prop_period',
                'default' => '30d',
                'options' => [
                    '7d' => 'blog.page_builder.period_7d',
                    '30d' => 'blog.page_builder.period_30d',
                    'all' => 'blog.page_builder.period_all',
                ],
            ],
            'limit' => [
                'type' => 'number',
                'label' => 'blog.page_builder.prop_limit',
                'default' => 5,
                'min' => 1,
                'max' => 20,
            ],
            'autoplay' => [
                'type' => 'boolean',
                'label' => 'blog.page_builder.prop_autoplay',
                'default' => false,
            ],
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $settingsService = $this->resolveSettingsService();
        $statsService = $this->resolveStatsService();

        if ($settingsService === null || $statsService === null) {
            return '';
        }

        $tenantId = (string)($slots['tenant_id'] ?? ($_SESSION['tenant_id'] ?? 'default'));
        if ($tenantId === '') {
            $tenantId = 'default';
        }

        if (empty($props)) {
            $pbProps = $this->resolvePageBuilderProps($tenantId);
            if ($pbProps !== null) {
                $props = $pbProps;
            }
        }

        $enabled = true;
        if (isset($props['enabled'])) {
            $enabled = (bool)$props['enabled'];
        } elseif ($settingsService !== null) {
            $enabled = (bool)$settingsService->get('slider_enabled', true, $tenantId);
        }

        if (isset($props['visible']) && !(bool)$props['visible']) {
            $enabled = false;
        }

        if (!$enabled) {
            return '';
        }

        $period = (string)($props['period'] ?? $settingsService->get('slider_period', '30d', $tenantId));
        $limit = isset($props['limit']) ? (int)$props['limit'] : (int)$settingsService->get('slider_limit', 5, $tenantId);
        $autoplay = isset($props['autoplay']) ? (bool)$props['autoplay'] : (bool)$settingsService->get('slider_autoplay', false, $tenantId);

        $posts = $statsService->getPopularPosts($tenantId, $limit, $period);
        if (empty($posts)) {
            return '';
        }

        \App\View\Theme\StyleLoader::getInstance()
            ->enqueue('blog_css')
            ->enqueue('blog_slider_js');

        return $this->renderMarkup($posts, $autoplay, $period);
    }

    private function renderMarkup(array $posts, bool $autoplay, string $period): string
    {
        $autoplayAttr = $autoplay ? ' data-autoplay="true"' : ' data-autoplay="false"';
        $totalSlides = count($posts);

        $html = '<div class="blog-hero-slider-wrap" data-blog-hero="true" data-blog-slider="true"' . $autoplayAttr . '>';
        $html .= '<div class="swiper blog-hero-swiper" role="region" aria-roledescription="carousel" aria-label="' . htmlspecialchars(__('blog.slider.heading')) . '">';
        $html .= '<div class="swiper-wrapper">';

        foreach ($posts as $index => $post) {
            if (!$post instanceof BlogPost) {
                continue;
            }

            $rev = $post->getLiveRevision() ?? $post->getCurrentRevision();
            $title = $rev ? htmlspecialchars($rev->getTitle()) : '';
            $excerpt = $rev ? htmlspecialchars($rev->getExcerpt() ?: mb_substr(strip_tags($rev->getContent()), 0, 160) . '...') : '';
            $url = function_exists('route') ? route('blog.show', ['slug' => $post->getSlug()]) : '/blog/yazi/' . $post->getSlug();
            $cover = $rev && $rev->getCoverImagePath() ? htmlspecialchars($rev->getCoverImagePath()) : '';
            $readingTime = $post->getReadingTime();
            $author = $post->getAuthorData();
            $categories = $post->getCategories();
            $isAi = $rev ? $rev->isAiGenerated() : $post->isAiGenerated();

            $viewsLabel = match ($period) {
                '7d' => __('blog.slider.views_period_7d', ['views' => (string)($post->getPeriodViews() ?? $post->getViewCount())]),
                'all' => __('blog.slider.views_period_all', ['views' => (string)($post->getPeriodViews() ?? $post->getViewCount())]),
                default => __('blog.slider.views_period_30d', ['views' => (string)($post->getPeriodViews() ?? $post->getViewCount())]),
            };

            $coverType = $this->determineCoverType($post, $cover);

            $html .= '<div class="swiper-slide blog-hero-slide" role="group" aria-roledescription="slide" aria-label="' . htmlspecialchars(__('blog.slider.slide_number', ['number' => $index + 1])) . '" data-slide-index="' . $index . '" data-cover-type="' . $coverType . '">';
            $html .= '<div class="blog-hero-slide__inner">';

            if ($coverType === 'poster') {
                $loadingAttr = $index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
                $html .= '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--poster" data-cover-type="poster">';
                $html .= '<div class="blog-hero-slide__cover-backdrop" style="background-image: url(\'' . $cover . '\');" aria-hidden="true"></div>';
                $html .= '<img src="' . $cover . '" alt="' . $title . '" class="blog-hero-slide__cover blog-hero-slide__cover--poster" width="600" height="360" ' . $loadingAttr . ' onerror="this.onerror=null;this.closest(\'.blog-hero-slide__cover-wrap\').classList.add(\'blog-hero-slide__cover-wrap--placeholder\');this.style.display=\'none\';" />';
                $html .= '</div>';
            } elseif ($coverType === 'landscape') {
                $loadingAttr = $index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
                $html .= '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--landscape" data-cover-type="landscape">';
                $html .= '<img src="' . $cover . '" alt="' . $title . '" class="blog-hero-slide__cover blog-hero-slide__cover--landscape" width="600" height="360" ' . $loadingAttr . ' onerror="this.onerror=null;this.closest(\'.blog-hero-slide__cover-wrap\').classList.add(\'blog-hero-slide__cover-wrap--placeholder\');this.style.display=\'none\';" />';
                $html .= '</div>';
            } else {
                $placeholderHtml = function_exists('render_blog_cover_placeholder')
                    ? render_blog_cover_placeholder($post->getId() ?? $index, $title, 'normal')
                    : '<i class="fa-solid fa-newspaper" aria-hidden="true"></i>';
                $html .= '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--placeholder" data-cover-type="placeholder">' . $placeholderHtml . '</div>';
            }

            $html .= '<div class="blog-hero-slide__content">';
            $html .= '<div class="blog-hero-slide__badges">';
            $html .= '<span class="blog-badge blog-badge--popular"><i class="fa-solid fa-fire" aria-hidden="true"></i> ' . htmlspecialchars(__('blog.slider.popular_badge')) . '</span>';

            if (!empty($categories)) {
                foreach (array_slice($categories, 0, 2) as $cat) {
                    $catUrl = function_exists('route') ? route('blog.category', ['slug' => $cat->getSlug()]) : '/blog/kategori/' . $cat->getSlug();
                    $html .= '<a href="' . htmlspecialchars($catUrl) . '" class="blog-badge" style="background-color: ' . htmlspecialchars($cat->getColor()) . '20; color: ' . htmlspecialchars($cat->getColor()) . ';">' . htmlspecialchars($cat->getName()) . '</a>';
                }
            }

            if ($isAi) {
                $html .= '<span class="blog-ai-badge" title="' . htmlspecialchars(__('blog.editor.is_ai_generated_help')) . '"><i class="fa-solid fa-robot" aria-hidden="true"></i> ' . htmlspecialchars(__('blog.ai_generated')) . '</span>';
            }

            $html .= '</div>';
            $html .= '<h2 class="blog-hero-slide__title"><a href="' . $url . '" class="blog-hero-slide__title-link">' . $title . '</a></h2>';
            $html .= '<p class="blog-hero-slide__excerpt">' . $excerpt . '</p>';

            $html .= '<div class="blog-hero-slide__meta">';
            $html .= '<div class="blog-hero-slide__author">';
            $authorAvatarHtml = '';
            if (function_exists('load_partial')) {
                ob_start();
                load_partial('avatar', [
                    'username' => $author['username'] ?? '',
                    'avatarUrl' => $author['avatar'] ?? '',
                    'size' => 32,
                    'loading' => 'lazy',
                    'class' => 'rounded-full inline-flex',
                ]);
                $authorAvatarHtml = (string)ob_get_clean();
            } elseif (!empty($author['avatar'])) {
                $authorAvatarHtml = '<img src="' . htmlspecialchars($author['avatar']) . '" alt="' . htmlspecialchars($author['username'] ?? '') . '" class="blog-hero-slide__author-avatar" />';
            } else {
                $initial = strtoupper(substr($author['username'] ?? 'U', 0, 1));
                $authorAvatarHtml = '<div class="blog-hero-slide__author-avatar--initial">' . htmlspecialchars($initial) . '</div>';
            }
            $html .= $authorAvatarHtml;
            $authorUrl = function_exists('route') ? route('blog.author', ['id' => $post->getAuthorId()]) : '/blog/yazar/' . $post->getAuthorId();
            $html .= '<a href="' . htmlspecialchars($authorUrl) . '" class="blog-hero-slide__author-name">' . htmlspecialchars($author['username'] ?? __('blog.common.anonymous_author')) . '</a>';
            $html .= '</div>';

            $html .= '<div class="blog-hero-slide__stats">';
            $html .= '<span class="blog-hero-slide__stat"><i class="fa-regular fa-clock" aria-hidden="true"></i> ' . $readingTime . ' ' . htmlspecialchars(__('blog.common.min_read')) . '</span>';
            $html .= '<span class="blog-hero-slide__stat"><i class="fa-regular fa-eye" aria-hidden="true"></i> ' . htmlspecialchars($viewsLabel) . '</span>';
            $html .= '</div>';
            $html .= '</div>';

            $html .= '<div class="blog-hero-slide__cta">';
            $html .= '<a href="' . $url . '" class="blog-btn blog-btn--primary blog-hero-slide__read-btn">' . htmlspecialchars(__('blog.slider.read_more')) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>';
            $html .= '</div>';

            $html .= '</div></div></div>';
        }

        $html .= '</div>';

        if ($totalSlides >= 1) {
            $html .= '<div class="blog-hero-controls">';
            $html .= '<button type="button" class="blog-hero-btn blog-hero-btn--prev" data-slider-prev="true" aria-label="' . htmlspecialchars(__('blog.slider.previous')) . '"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>';
            $html .= '<div class="swiper-pagination blog-hero-pagination" role="tablist"></div>';
            $html .= '<button type="button" class="blog-hero-btn blog-hero-btn--next" data-slider-next="true" aria-label="' . htmlspecialchars(__('blog.slider.next')) . '"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>';

            if ($autoplay) {
                $html .= '<button type="button" class="blog-hero-btn blog-hero-btn--autoplay" data-hero-autoplay-toggle="true" aria-label="' . htmlspecialchars(__('blog.slider.pause')) . '" data-label-play="' . htmlspecialchars(__('blog.slider.play')) . '" data-label-pause="' . htmlspecialchars(__('blog.slider.pause')) . '"><i class="fa-solid fa-pause" aria-hidden="true"></i></button>';
            }

            $html .= '</div>';
        }

        $html .= '</div></div>';

        return $html;
    }

    private function resolveStatsService(): ?BlogStatsService
    {
        if ($this->statsService !== null) {
            return $this->statsService;
        }

        if (function_exists('app') && app()->has(BlogStatsService::class)) {
            return app(BlogStatsService::class);
        }

        if (Container::getInstance()->has(BlogStatsService::class)) {
            return Container::getInstance()->get(BlogStatsService::class);
        }

        return null;
    }

    private function resolveSettingsService(): ?BlogSettingsService
    {
        if ($this->settingsService !== null) {
            return $this->settingsService;
        }

        if (function_exists('app') && app()->has(BlogSettingsService::class)) {
            return app(BlogSettingsService::class);
        }

        if (Container::getInstance()->has(BlogSettingsService::class)) {
            return Container::getInstance()->get(BlogSettingsService::class);
        }

        return null;
    }

    private function determineCoverType(BlogPost $post, string $cover): string
    {
        if ($cover === '') {
            return 'placeholder';
        }

        $posterKeywords = ['anime', 'manga', 'manhwa', 'webtoon', 'light-novel', 'web-novel', 'novel', 'doujinshi', 'donghua'];

        $categories = $post->getCategories();
        foreach ($categories as $cat) {
            $slug = strtolower((string)(method_exists($cat, 'getSlug') ? $cat->getSlug() : ($cat->slug ?? '')));
            foreach ($posterKeywords as $keyword) {
                if (str_contains($slug, $keyword)) {
                    return 'poster';
                }
            }
        }

        $tags = $post->getTags();
        foreach ($tags as $tag) {
            $slug = strtolower((string)(method_exists($tag, 'getSlug') ? $tag->getSlug() : ($tag->slug ?? '')));
            foreach ($posterKeywords as $keyword) {
                if (str_contains($slug, $keyword)) {
                    return 'poster';
                }
            }
        }

        return 'landscape';
    }

    private function resolvePageBuilderProps(string $tenantId): ?array
    {
        try {
            if (function_exists('app') && app()->has(\App\View\PageBuilder\LayoutManager::class)) {
                $layoutManager = app(\App\View\PageBuilder\LayoutManager::class);
                $blogLayout = $layoutManager->getLayoutBySlug('blog', $tenantId);
                if ($blogLayout !== null && !empty($blogLayout['layout_data'])) {
                    $widgetProps = $this->findWidgetPropsInLayoutData($blogLayout['layout_data']);
                    if ($widgetProps !== null) {
                        return $widgetProps;
                    }
                }
            }

            if (function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)) {
                $forumShell = app(\App\View\Shell\ForumShell::class);
                $shellDoc = $forumShell->resolveShellDocument($tenantId, 'default');
                if (!empty($shellDoc->nodes)) {
                    $widgetProps = $this->findWidgetPropsInNodes($shellDoc->nodes);
                    if ($widgetProps !== null) {
                        return $widgetProps;
                    }
                }
            }
        } catch (\Throwable $exception) {
            error_log($exception->getMessage());
        }

        return null;
    }

    private function findWidgetPropsInNodes(array $nodes): ?array
    {
        foreach ($nodes as $node) {
            $name = (string)($node['name'] ?? ($node['component'] ?? ''));
            if ($name === 'blog_slider' || $name === 'blog-slider') {
                return (array)($node['props'] ?? []);
            }
            if (!empty($node['children']) && is_array($node['children'])) {
                $found = $this->findWidgetPropsInNodes($node['children']);
                if ($found !== null) {
                    return $found;
                }
            }
        }
        return null;
    }

    private function findWidgetPropsInLayoutData(array $layoutData): ?array
    {
        $sections = $layoutData['sections'] ?? [];
        foreach ($sections as $section) {
            $rows = $section['rows'] ?? [];
            foreach ($rows as $row) {
                $columns = $row['columns'] ?? [];
                foreach ($columns as $column) {
                    $widgets = $column['widgets'] ?? ($column['components'] ?? []);
                    foreach ($widgets as $widget) {
                        $name = (string)($widget['component'] ?? ($widget['name'] ?? ''));
                        if ($name === 'blog_slider' || $name === 'blog-slider') {
                            return (array)($widget['props'] ?? []);
                        }
                    }
                }
            }
        }
        return null;
    }
}
