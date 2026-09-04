<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Services;

use App\Application\Admin\Categories\CategorySeoWriterInterface;
use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;

class CategorySeoService implements CategorySeoWriterInterface
{
    private ?SeoMetadataRepositoryInterface $repository;

    public function __construct(mixed $repository = null)
    {
        if ($repository instanceof SeoMetadataRepositoryInterface) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(SeoMetadataRepositoryInterface::class)) {
            $this->repository = app(SeoMetadataRepositoryInterface::class);
        } elseif (is_object($repository)) {
            $repoClass = 'App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository';
            $this->repository = class_exists($repoClass) ? new $repoClass($repository) : null;
        } else {
            $this->repository = null;
        }
    }

    public function getSeoForCategory(int $categoryId): ?array
    {
        return $this->repository->findCategorySeo($categoryId);
    }

    public function saveSeoForCategory(int $categoryId, array $data): void
    {
        $this->repository->saveCategorySeo($categoryId, $data);
    }

    public function deleteSeoForCategory(int $categoryId): void
    {
        $this->repository->deleteCategorySeo($categoryId);
    }

    public function renderHeadMeta(int $categoryId): string
    {
        $seo = $this->getSeoForCategory($categoryId);
        if ($seo === null) {
            return '';
        }

        $html = '';
        if (!empty($seo['meta_description'])) {
            $html .= '<meta name="description" content="' . htmlspecialchars($seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta property="og:description" content="' . htmlspecialchars($seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['meta_keywords'])) {
            $html .= '<meta name="keywords" content="' . htmlspecialchars($seo['meta_keywords'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['meta_title'])) {
            $html .= '<meta property="og:title" content="' . htmlspecialchars($seo['meta_title'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['canonical_url'])) {
            $html .= '<link rel="canonical" href="' . htmlspecialchars($seo['canonical_url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_image'])) {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['robots_control'])) {
            $html .= '<meta name="robots" content="' . htmlspecialchars($seo['robots_control'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        return $html;
    }

    public function renderFormFields(?int $categoryId = null): string
    {
        $seo = $categoryId !== null ? $this->getSeoForCategory($categoryId) : null;
        $title = (string)($seo['meta_title'] ?? '');
        $desc = (string)($seo['meta_description'] ?? '');
        $keywords = (string)($seo['meta_keywords'] ?? '');
        $canonical = (string)($seo['canonical_url'] ?? '');
        $ogImage = (string)($seo['og_image'] ?? '');
        $robots = (string)($seo['robots_control'] ?? 'index, follow');

        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $titleInput = \App\View\Form\ThemeInputRenderer::text('seo_meta_title', $title, [
            'id' => 'inputSeoMetaTitle',
            'placeholder' => __('plugins.thread_seo.meta_title_placeholder'),
            'maxlength' => 60,
        ]);
        $descriptionInput = \App\View\Form\ThemeInputRenderer::textarea('seo_meta_description', $desc, 2, [
            'id' => 'inputSeoMetaDesc',
            'placeholder' => __('plugins.thread_seo.meta_description_placeholder'),
        ]);
        $keywordsInput = \App\View\Form\ThemeInputRenderer::text('seo_meta_keywords', $keywords, [
            'placeholder' => __('plugins.thread_seo.meta_keywords_placeholder'),
        ]);
        $canonicalInput = \App\View\Form\ThemeInputRenderer::url('seo_canonical_url', $canonical, ['placeholder' => __('plugins.thread_seo.category_url_placeholder')]);
        $ogImageInput = \App\View\Form\ThemeInputRenderer::url('seo_og_image', $ogImage, ['placeholder' => __('plugins.thread_seo.category_url_placeholder')]);
        $robotsInput = \App\View\Form\ThemeInputRenderer::select('seo_robots_control', [
            'index, follow' => __('plugins.thread_seo.category_robots_index_follow'),
            'noindex, follow' => __('plugins.thread_seo.category_robots_noindex_follow'),
            'noindex, nofollow' => __('plugins.thread_seo.category_robots_noindex_nofollow'),
        ], $robots);

        $titleFallback = $escape(__('plugins.thread_seo.category_preview_title'));
        $descriptionFallback = $escape(__('plugins.thread_seo.category_preview_description'));
        $previewTitle = $escape($title !== '' ? $title : __('plugins.thread_seo.category_preview_title'));
        $previewDescription = $escape($desc !== '' ? $desc : __('plugins.thread_seo.category_preview_description'));
        $preview = '<div class="bg-dark-bg/80 border border-dark-border/60 rounded-xl p-4 space-y-1 font-sans shadow-inner" data-category-seo-preview data-title-fallback="' . $titleFallback . '" data-description-fallback="' . $descriptionFallback . '">'
            . '<span class="text-[10px] uppercase font-bold text-dark-muted tracking-wider block mb-1">' . $escape(__('plugins.thread_seo.category_preview_label')) . '</span>'
            . '<div class="text-emerald-400 text-xs truncate font-mono">' . $escape(__('plugins.thread_seo.category_preview_url')) . '</div>'
            . '<div class="text-brand-400 font-bold text-sm truncate" id="seoSerpTitle">' . $previewTitle . '</div>'
            . '<div class="text-dark-muted text-xs line-clamp-2 leading-relaxed" id="seoSerpDesc">' . $previewDescription . '</div>'
            . '</div>';

        $fields = '<p class="text-[11px] text-dark-muted m-0">' . $escape(__('plugins.thread_seo.category_section_subtitle')) . '</p>'
            . $preview
            . '<div class="grid grid-cols-1 md:grid-cols-2 gap-6">'
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.meta_title'), $titleInput . '<span class="text-[10px] text-dark-muted" id="seoTitleCount"></span>')
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.meta_keywords'), $keywordsInput)
            . '</div>'
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.meta_description'), $descriptionInput . '<span class="text-[10px] text-dark-muted" id="seoDescCount"></span>')
            . '<div class="grid grid-cols-1 md:grid-cols-3 gap-4">'
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.category_canonical_url'), $canonicalInput)
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.category_og_image'), $ogImageInput)
            . \App\View\Form\ThemeInputRenderer::group(__('plugins.thread_seo.category_robots_control'), $robotsInput)
            . '</div>';

        return \App\View\Form\ThemeInputRenderer::card(
            __('plugins.thread_seo.category_section_title'),
            'fa-solid fa-magnifying-glass-chart',
            $fields
        );
    }
}
