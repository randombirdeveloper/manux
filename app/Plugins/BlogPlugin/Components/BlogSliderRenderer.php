<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Components;

use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;

final class BlogSliderRenderer
{
    public function renderMarkup(array $posts, bool $autoplay, string $period): string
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
            $html .= $this->renderSlide($post, (int)$index, $period);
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

        return $html . '</div></div>';
    }

    private function renderSlide(BlogPost $post, int $index, string $period): string
    {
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

        $html = '<div class="swiper-slide blog-hero-slide" role="group" aria-roledescription="slide" aria-label="' . htmlspecialchars(__('blog.slider.slide_number', ['number' => $index + 1])) . '" data-slide-index="' . $index . '" data-cover-type="' . $coverType . '">';
        $html .= '<div class="blog-hero-slide__inner">';
        $html .= $this->renderCover($post, $index, $title, $cover, $coverType);

        $html .= '<div class="blog-hero-slide__content"><div class="blog-hero-slide__badges">';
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
        $html .= '<div class="blog-hero-slide__meta"><div class="blog-hero-slide__author">';
        $html .= $this->renderAuthorAvatar($author);
        $authorUrl = function_exists('route') ? route('blog.author', ['id' => $post->getAuthorId()]) : '/blog/yazar/' . $post->getAuthorId();
        $html .= '<a href="' . htmlspecialchars($authorUrl) . '" class="blog-hero-slide__author-name">' . htmlspecialchars($author['username'] ?? __('blog.common.anonymous_author')) . '</a>';
        $html .= '</div><div class="blog-hero-slide__stats">';
        $html .= '<span class="blog-hero-slide__stat"><i class="fa-regular fa-clock" aria-hidden="true"></i> ' . $readingTime . ' ' . htmlspecialchars(__('blog.common.min_read')) . '</span>';
        $html .= '<span class="blog-hero-slide__stat"><i class="fa-regular fa-eye" aria-hidden="true"></i> ' . htmlspecialchars($viewsLabel) . '</span>';
        $html .= '</div></div>';
        $html .= '<div class="blog-hero-slide__cta"><a href="' . $url . '" class="blog-btn blog-btn--primary blog-hero-slide__read-btn">' . htmlspecialchars(__('blog.slider.read_more')) . ' <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></div>';

        return $html . '</div></div></div>';
    }

    private function renderCover(BlogPost $post, int $index, string $title, string $cover, string $coverType): string
    {
        if ($coverType === 'poster') {
            $loadingAttr = $index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
            return '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--poster" data-cover-type="poster"><div class="blog-hero-slide__cover-backdrop" style="background-image: url(\'' . $cover . '\');" aria-hidden="true"></div><img src="' . $cover . '" alt="' . $title . '" class="blog-hero-slide__cover blog-hero-slide__cover--poster" width="600" height="360" ' . $loadingAttr . ' onerror="this.onerror=null;this.closest(\'.blog-hero-slide__cover-wrap\').classList.add(\'blog-hero-slide__cover-wrap--placeholder\');this.style.display=\'none\';" /></div>';
        }
        if ($coverType === 'landscape') {
            $loadingAttr = $index === 0 ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
            return '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--landscape" data-cover-type="landscape"><img src="' . $cover . '" alt="' . $title . '" class="blog-hero-slide__cover blog-hero-slide__cover--landscape" width="600" height="360" ' . $loadingAttr . ' onerror="this.onerror=null;this.closest(\'.blog-hero-slide__cover-wrap\').classList.add(\'blog-hero-slide__cover-wrap--placeholder\');this.style.display=\'none\';" /></div>';
        }
        $placeholderHtml = function_exists('render_blog_cover_placeholder')
            ? render_blog_cover_placeholder($post->getId() ?? $index, $title, 'normal')
            : '<i class="fa-solid fa-newspaper" aria-hidden="true"></i>';
        return '<div class="blog-hero-slide__cover-wrap blog-hero-slide__cover-wrap--placeholder" data-cover-type="placeholder">' . $placeholderHtml . '</div>';
    }

    private function renderAuthorAvatar(?array $author): string
    {
        if (function_exists('load_partial')) {
            ob_start();
            load_partial('avatar', [
                'username' => $author['username'] ?? '',
                'avatarUrl' => $author['avatar'] ?? '',
                'size' => 32,
                'loading' => 'lazy',
                'class' => 'rounded-full inline-flex',
            ]);
            return (string)ob_get_clean();
        }
        if (!empty($author['avatar'])) {
            return '<img src="' . htmlspecialchars($author['avatar']) . '" alt="' . htmlspecialchars($author['username'] ?? '') . '" class="blog-hero-slide__author-avatar" />';
        }
        $initial = strtoupper(substr($author['username'] ?? 'U', 0, 1));
        return '<div class="blog-hero-slide__author-avatar--initial">' . htmlspecialchars($initial) . '</div>';
    }

    private function determineCoverType(BlogPost $post, string $cover): string
    {
        if ($cover === '') {
            return 'placeholder';
        }

        $posterKeywords = ['anime', 'manga', 'manhwa', 'webtoon', 'light-novel', 'web-novel', 'novel', 'doujinshi', 'donghua'];

        foreach ($post->getCategories() as $cat) {
            $slug = strtolower((string)(method_exists($cat, 'getSlug') ? $cat->getSlug() : ($cat->slug ?? '')));
            foreach ($posterKeywords as $keyword) {
                if (str_contains($slug, $keyword)) {
                    return 'poster';
                }
            }
        }

        foreach ($post->getTags() as $tag) {
            $slug = strtolower((string)(method_exists($tag, 'getSlug') ? $tag->getSlug() : ($tag->slug ?? '')));
            foreach ($posterKeywords as $keyword) {
                if (str_contains($slug, $keyword)) {
                    return 'poster';
                }
            }
        }

        return 'landscape';
    }
}
