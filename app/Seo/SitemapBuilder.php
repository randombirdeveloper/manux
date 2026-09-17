<?php

declare(strict_types=1);

namespace App\Seo;

final class SitemapBuilder
{
    private int $maxUrlsPerShard;

    public function __construct(int $maxUrlsPerShard = 45000)
    {
        $this->maxUrlsPerShard = max(1, $maxUrlsPerShard);
    }

    public function buildUrlsetXml(iterable $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($entries as $entry) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($entry->loc, ENT_XML1, 'UTF-8') . "</loc>\n";

            if ($entry->lastmod !== null) {
                $xml .= '    <lastmod>' . htmlspecialchars($entry->lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
            }

            if ($entry->changefreq !== null) {
                $xml .= '    <changefreq>' . htmlspecialchars($entry->changefreq, ENT_XML1, 'UTF-8') . "</changefreq>\n";
            }

            if ($entry->priority !== null) {
                $xml .= '    <priority>' . number_format($entry->priority, 1, '.', '') . "</priority>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= '</urlset>';
        return $xml;
    }

    public function buildIndexXml(array $shardUrls, ?string $lastmod = null): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($shardUrls as $url) {
            $xml .= "  <sitemap>\n";
            $xml .= '    <loc>' . htmlspecialchars($url, ENT_XML1, 'UTF-8') . "</loc>\n";
            if ($lastmod !== null) {
                $xml .= '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
            }
            $xml .= "  </sitemap>\n";
        }

        $xml .= '</sitemapindex>';
        return $xml;
    }

    public function getMaxUrlsPerShard(): int
    {
        return $this->maxUrlsPerShard;
    }
}
