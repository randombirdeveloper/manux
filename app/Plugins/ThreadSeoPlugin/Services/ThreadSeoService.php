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
        } elseif (function_exists('app') && app()->has(SeoMetadataRepositoryInterface::class)) {
            $this->repository = app(SeoMetadataRepositoryInterface::class);
        } elseif (is_object($repository)) {
            $repoClass = 'App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository';
            $this->repository = class_exists($repoClass) ? new $repoClass($repository) : null;
        } else {
            $this->repository = null;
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
        $seo = $this->getSeoForThread($threadId);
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
