<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Services;

use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;

class ThreadSeoService
{
    private ?SeoMetadataRepositoryInterface $repository;

    public function __construct(mixed $repository = null)
    {
        if ($repository instanceof SeoMetadataRepositoryInterface) {
            $this->repository = $repository;
        } elseif ($repository !== null) {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository', $repository);
            $this->repository = $created instanceof SeoMetadataRepositoryInterface ? $created : null;
        } elseif (function_exists('app') && app()->has(SeoMetadataRepositoryInterface::class)) {
            $this->repository = app(SeoMetadataRepositoryInterface::class);
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository', null);
            $this->repository = $created instanceof SeoMetadataRepositoryInterface ? $created : null;
        }
    }

    public function getSeoForThread(int $threadId): ?array
    {
        return $this->repository->findThreadSeo($threadId);
    }

    public function saveSeoForThread(int $threadId, array $data): void
    {
        $this->repository->saveThreadSeo($threadId, $data);
    }

    public function deleteSeoForThread(int $threadId): void
    {
        $this->repository->deleteThreadSeo($threadId);
    }

    public function renderHeadMeta(int $threadId): string
    {
        $seo = $this->getSeoForThread($threadId) ?? [];

        $ogType = !empty($seo['og_type']) ? $seo['og_type'] : 'article';
        $twitterCard = !empty($seo['twitter_card']) ? $seo['twitter_card'] : 'summary_large_image';
        $canonicalUrl = !empty($seo['canonical_url']) ? $seo['canonical_url'] : route_path('threads.show', ['id' => $threadId]);

        $html = '';
        $html .= '<meta property="og:type" content="' . htmlspecialchars($ogType, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<meta name="twitter:card" content="' . htmlspecialchars($twitterCard, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<link rel="canonical" href="' . htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";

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
        if (!empty($seo['og_image'])) {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        return $html;
    }

    public function renderFormFields(?int $threadId = null): string
    {
        $seo = $threadId !== null ? $this->getSeoForThread($threadId) : null;
        $title = (string)($seo['meta_title'] ?? '');
        $desc = (string)($seo['meta_description'] ?? '');
        $keywords = (string)($seo['meta_keywords'] ?? '');

        $seoTitleLabel = __('plugins.thread_seo.meta_title');
        $seoDescLabel = __('plugins.thread_seo.meta_description');
        $seoKeywordsLabel = __('plugins.thread_seo.meta_keywords');
        $sectionTitle = __('plugins.thread_seo.section_title');

        $titleInput = \App\View\Form\ThemeInputRenderer::text('seo_meta_title', $title, ['placeholder' => __('plugins.thread_seo.meta_title_placeholder')]);
        $titleGroup = \App\View\Form\ThemeInputRenderer::group($seoTitleLabel, $titleInput);

        $descInput = \App\View\Form\ThemeInputRenderer::textarea('seo_meta_description', $desc, 2, ['placeholder' => __('plugins.thread_seo.meta_description_placeholder')]);
        $descGroup = \App\View\Form\ThemeInputRenderer::group($seoDescLabel, $descInput);

        $keywordsInput = \App\View\Form\ThemeInputRenderer::text('seo_meta_keywords', $keywords, ['placeholder' => __('plugins.thread_seo.meta_keywords_placeholder')]);
        $keywordsGroup = \App\View\Form\ThemeInputRenderer::group($seoKeywordsLabel, $keywordsInput);

        $fieldsHtml = $titleGroup . $descGroup . $keywordsGroup;

        return \App\View\Form\ThemeInputRenderer::card($sectionTitle, 'fa-solid fa-magnifying-glass-chart', $fieldsHtml);
    }
}
