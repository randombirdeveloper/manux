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
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository', $repository);
            $this->repository = $created instanceof SeoMetadataRepositoryInterface ? $created : null;
        }
    }

    public function getSettings(string $page = 'global'): ?array
    {
        return $this->repository?->findSiteSeo($page);
    }

    public function saveSettings(string $page, array $data): void
    {
        $this->repository?->saveSiteSeo($page, $data);
    }

    public function renderHeadMeta(string $page = 'global'): string
    {
        $seo = $this->getSettings($page);
        if ($seo === null) {
            $seo = $this->getSettings('global');
        }

        if ($seo === null) {
            $seo = [];
        }

        $siteName = (string)\App\Core\Config::get('app.name', 'Manux');
        $locale = function_exists('app') && app()->hasBindingOrInstance('locale') && is_string(app('locale'))
            ? app('locale')
            : \App\Domain\LocaleContext::get();
        $twitterCard = !empty($seo['twitter_card']) ? $seo['twitter_card'] : 'summary_large_image';
        $siteNameVal = !empty($seo['og_site_name']) ? $seo['og_site_name'] : $siteName;
        $localeVal = !empty($seo['og_locale']) ? $seo['og_locale'] : $locale;

        $html = '';
        $html .= '<meta property="og:site_name" content="' . htmlspecialchars($siteNameVal, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<meta property="og:locale" content="' . htmlspecialchars($localeVal, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<meta name="twitter:card" content="' . htmlspecialchars($twitterCard, ENT_QUOTES, 'UTF-8') . '">' . "\n";

        if (!empty($seo['meta_description'])) {
            $html .= '<meta name="description" content="' . htmlspecialchars(localized_value($seo['meta_description']), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['meta_keywords'])) {
            $html .= '<meta name="keywords" content="' . htmlspecialchars(localized_value($seo['meta_keywords']), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['robots'])) {
            $html .= '<meta name="robots" content="' . htmlspecialchars($seo['robots'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_title']) || !empty($seo['meta_title'])) {
            $ogT = localized_value(!empty($seo['og_title']) ? $seo['og_title'] : $seo['meta_title']);
            $html .= '<meta property="og:title" content="' . htmlspecialchars($ogT, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:title" content="' . htmlspecialchars($ogT, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_description']) || !empty($seo['meta_description'])) {
            $ogD = localized_value(!empty($seo['og_description']) ? $seo['og_description'] : $seo['meta_description']);
            $html .= '<meta property="og:description" content="' . htmlspecialchars($ogD, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:description" content="' . htmlspecialchars($ogD, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_type'])) {
            $html .= '<meta property="og:type" content="' . htmlspecialchars($seo['og_type'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['og_image'])) {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
            $html .= '<meta name="twitter:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!empty($seo['canonical_url'])) {
            $html .= '<link rel="canonical" href="' . htmlspecialchars($seo['canonical_url'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        $structuredData = !empty($seo['structured_data'])
            ? (string)$seo['structured_data']
            : '{"@context": "https://schema.org", "@type": "WebSite", "name": "' . $siteNameVal . '", "url": "' . (string)\App\Core\Config::get('app.url', 'https://forum.example.com') . '"}';

        $safeStructured = str_ireplace(['</script', "\x3c!--"], ['<\/script', "\x3c\\!--"], $structuredData);
        $html .= '<script type="application/ld+json">' . $safeStructured . '</script>' . "\n";

        return $html;
    }
}
