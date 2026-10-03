<?php

declare(strict_types=1);

namespace App\Seo;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;

class SitemapGenerator
{
    private EntityStoreInterface $em;
    private string $baseUrl;

    public function __construct(?EntityStoreInterface $em = null, string $baseUrl = 'http://localhost:8080')
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function generate(int $maxUrlsPerShard = 50000): string
    {
        try {
            $categories = $this->em->findAll(Category::class);
        } catch (\Throwable $e) {
            $categories = [];
        }

        try {
            $threads = $this->em->findAll(Thread::class);
        } catch (\Throwable $e) {
            $threads = [];
        }

        $urls = [];
        $urls[] = [
            'loc' => $this->baseUrl . '/',
            'changefreq' => 'daily',
            'priority' => '1.0',
            'lastmod' => date('Y-m-d'),
        ];

        foreach ($categories as $cat) {
            $urls[] = [
                'loc' => $this->resolveCategoryUrl($cat),
                'changefreq' => 'weekly',
                'priority' => '0.8',
                'lastmod' => date('Y-m-d'),
            ];
        }

        foreach ($threads as $t) {
            $date = !empty($t->updated_at) ? (string)$t->updated_at : (!empty($t->created_at) ? (string)$t->created_at : date('Y-m-d'));
            $urls[] = [
                'loc' => $this->resolveThreadUrl($t),
                'changefreq' => 'daily',
                'priority' => '0.9',
                'lastmod' => date('Y-m-d', strtotime($date) ?: time()),
            ];
        }

        if (count($urls) > $maxUrlsPerShard) {
            return $this->generateIndexWithShards($urls, $maxUrlsPerShard);
        }

        $xml = $this->buildUrlsetXml($urls);
        $outputPath = \App\Core\Path::public('sitemap.xml');
        if (is_dir(dirname($outputPath))) {
            file_put_contents($outputPath, $xml);
        }

        return $xml;
    }

    public function generateShards(int $maxUrlsPerShard = 50000): array
    {
        try {
            $categories = $this->em->findAll(Category::class);
        } catch (\Throwable $e) {
            $categories = [];
        }

        try {
            $threads = $this->em->findAll(Thread::class);
        } catch (\Throwable $e) {
            $threads = [];
        }

        $urls = [];
        $urls[] = ['loc' => $this->baseUrl . '/', 'changefreq' => 'daily', 'priority' => '1.0', 'lastmod' => date('Y-m-d')];
        foreach ($categories as $cat) {
            $urls[] = ['loc' => $this->resolveCategoryUrl($cat), 'changefreq' => 'weekly', 'priority' => '0.8', 'lastmod' => date('Y-m-d')];
        }
        foreach ($threads as $t) {
            $date = !empty($t->updated_at) ? (string)$t->updated_at : (!empty($t->created_at) ? (string)$t->created_at : date('Y-m-d'));
            $urls[] = ['loc' => $this->resolveThreadUrl($t), 'changefreq' => 'daily', 'priority' => '0.9', 'lastmod' => date('Y-m-d', strtotime($date) ?: time())];
        }

        $chunks = array_chunk($urls, max(1, $maxUrlsPerShard));
        $shards = [];

        foreach ($chunks as $index => $chunk) {
            $shardNum = $index + 1;
            $shardFilename = "sitemap-threads-{$shardNum}.xml";
            $shards[$shardFilename] = $this->buildUrlsetXml($chunk);
        }

        return $shards;
    }

    private function generateIndexWithShards(array $urls, int $maxUrlsPerShard): string
    {
        $chunks = array_chunk($urls, max(1, $maxUrlsPerShard));
        $indexXml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $indexXml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        $publicDir = \App\Core\Path::public();

        foreach ($chunks as $index => $chunk) {
            $shardNum = $index + 1;
            $shardFilename = "sitemap-threads-{$shardNum}.xml";
            $shardXml = $this->buildUrlsetXml($chunk);

            if (is_dir($publicDir)) {
                file_put_contents($publicDir . '/' . $shardFilename, $shardXml);
            }

            $lastmod = $chunk[count($chunk) - 1]['lastmod'] ?? date('Y-m-d');
            $indexXml .= '  <sitemap>' . PHP_EOL;
            $indexXml .= '    <loc>' . $this->baseUrl . '/' . $shardFilename . '</loc>' . PHP_EOL;
            $indexXml .= '    <lastmod>' . $lastmod . '</lastmod>' . PHP_EOL;
            $indexXml .= '  </sitemap>' . PHP_EOL;
        }

        $indexXml .= '</sitemapindex>';
        if (is_dir($publicDir)) {
            file_put_contents($publicDir . '/sitemap-index.xml', $indexXml);
        }

        return $indexXml;
    }

    private function buildUrlsetXml(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        foreach ($urls as $u) {
            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . '</loc>' . PHP_EOL;
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1, 'UTF-8') . '</lastmod>' . PHP_EOL;
            }
            if (!empty($u['changefreq'])) {
                $xml .= '    <changefreq>' . htmlspecialchars($u['changefreq'], ENT_XML1, 'UTF-8') . '</changefreq>' . PHP_EOL;
            }
            if (!empty($u['priority'])) {
                $xml .= '    <priority>' . htmlspecialchars($u['priority'], ENT_XML1, 'UTF-8') . '</priority>' . PHP_EOL;
            }
            $xml .= '  </url>' . PHP_EOL;
        }

        $xml .= '</urlset>';
        return $xml;
    }

    private function resolveCategoryUrl(object $cat): string
    {
        $slug = !empty($cat->slug) ? (string)$cat->slug : (string)($cat->id ?? '');
        $id = (int)($cat->id ?? 0);
        $path = route_path('categories.show', ['slug' => $slug, 'id' => $id !== 0 ? (string)$id : $slug]);

        return $this->baseUrl . $path;
    }

    private function resolveThreadUrl(object $t): string
    {
        $slug = !empty($t->slug) ? (string)$t->slug : (string)($t->id ?? '');
        $id = (int)($t->id ?? 0);
        $path = route_path('threads.show', ['slug' => $slug, 'id' => $id !== 0 ? (string)$id : $slug]);

        return $this->baseUrl . $path;
    }
}

