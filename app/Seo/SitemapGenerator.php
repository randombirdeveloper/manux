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

    public function generate(): string
    {
        $categories = $this->em->findAll(Category::class);
        $threads = $this->em->findAll(Thread::class);

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        $xml .= '<url><loc>' . $this->baseUrl . '/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';

        foreach ($categories as $cat) {
            $xml .= '<url><loc>' . $this->baseUrl . '/category/' . $cat->slug . '</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>';
        }

        foreach ($threads as $t) {
            $xml .= '<url><loc>' . $this->baseUrl . '/thread/' . $t->id . '</loc><changefreq>daily</changefreq><priority>0.9</priority></url>';
        }

        $xml .= '</urlset>';

        $outputPath = __DIR__ . '/../../public/sitemap.xml';
        file_put_contents($outputPath, $xml);

        return $xml;
    }
}

