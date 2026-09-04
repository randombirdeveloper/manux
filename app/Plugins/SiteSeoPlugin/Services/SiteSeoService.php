<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin\Services;

use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;

class SiteSeoService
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

    public function getSettings(string $page = 'global'): ?array
    {
        return $this->repository->findSiteSeo($page);
    }

    public function saveSettings(string $page, array $data): void
    {
        $this->repository->saveSiteSeo($page, $data);
    }

    public function renderHeadMeta(string $page = 'global'): string
    {
        $seo = $this->getSettings($page);
        if ($seo === null) {
            $seo = $this->getSettings('global');
        }

        if ($seo === null) {
            return '';
        }

        $html = '';
        if (!empty($seo['meta_description'])) {
            $html .= '<meta name="description" content="' . htmlspecialchars($seo['meta_description'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['meta_keywords'])) {
            $html .= '<meta name="keywords" content="' . htmlspecialchars($seo['meta_keywords'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['robots'])) {
            $html .= '<meta name="robots" content="' . htmlspecialchars($seo['robots'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_title']) || !empty($seo['meta_title'])) {
            $ogT = !empty($seo['og_title']) ? $seo['og_title'] : $seo['meta_title'];
            $html .= '<meta property="og:title" content="' . htmlspecialchars($ogT, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:title" content="' . htmlspecialchars($ogT, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_description']) || !empty($seo['meta_description'])) {
            $ogD = !empty($seo['og_description']) ? $seo['og_description'] : $seo['meta_description'];
            $html .= '<meta property="og:description" content="' . htmlspecialchars($ogD, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:description" content="' . htmlspecialchars($ogD, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_type'])) {
            $html .= '<meta property="og:type" content="' . htmlspecialchars($seo['og_type'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['twitter_card'])) {
            $html .= '<meta name="twitter:card" content="' . htmlspecialchars($seo['twitter_card'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_image'])) {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['canonical_url'])) {
            $html .= '<link rel="canonical" href="' . htmlspecialchars($seo['canonical_url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['structured_data'])) {
            $html .= '<script type="application/ld+json">' . $seo['structured_data'] . '</script>' . "\n";
        }

        return $html;
    }
}
