<?php

declare(strict_types=1);

namespace App\Plugins\SiteSeoPlugin\Services;

use App\Database\Connection;
use PDO;

class SiteSeoService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getSettings(string $page = 'global'): ?array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM site_seo_settings WHERE page_identifier = :page LIMIT 1");
        if ($stmt === false) {
            return null;
        }

        $stmt->execute(['page' => $page]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int)($row['id'] ?? 0),
            'page_identifier' => (string)($row['page_identifier'] ?? ''),
            'meta_title' => (string)($row['meta_title'] ?? ''),
            'meta_description' => (string)($row['meta_description'] ?? ''),
            'meta_keywords' => (string)($row['meta_keywords'] ?? ''),
            'og_title' => (string)($row['og_title'] ?? ''),
            'og_description' => (string)($row['og_description'] ?? ''),
            'og_image' => (string)($row['og_image'] ?? ''),
            'og_type' => (string)($row['og_type'] ?? 'website'),
            'twitter_card' => (string)($row['twitter_card'] ?? 'summary_large_image'),
            'canonical_url' => (string)($row['canonical_url'] ?? ''),
            'robots' => (string)($row['robots'] ?? 'index, follow'),
            'structured_data' => (string)($row['structured_data'] ?? ''),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    public function saveSettings(string $page, array $data): void
    {
        $pdo = $this->connection->getPdo();
        $existing = $this->getSettings($page);
        $now = date('Y-m-d H:i:s');

        $title = trim((string)($data['meta_title'] ?? ''));
        $desc = trim((string)($data['meta_description'] ?? ''));
        $keywords = trim((string)($data['meta_keywords'] ?? ''));
        $ogTitle = trim((string)($data['og_title'] ?? ''));
        $ogDesc = trim((string)($data['og_description'] ?? ''));
        $ogImage = trim((string)($data['og_image'] ?? ''));
        $ogType = trim((string)($data['og_type'] ?? 'website'));
        $twitterCard = trim((string)($data['twitter_card'] ?? 'summary_large_image'));
        $canonical = trim((string)($data['canonical_url'] ?? ''));
        $robots = trim((string)($data['robots'] ?? 'index, follow'));
        $structuredData = trim((string)($data['structured_data'] ?? ''));

        if ($existing !== null) {
            $stmt = $pdo->prepare("UPDATE site_seo_settings SET meta_title = :meta_title, meta_description = :meta_description, meta_keywords = :meta_keywords, og_title = :og_title, og_description = :og_description, og_image = :og_image, og_type = :og_type, twitter_card = :twitter_card, canonical_url = :canonical_url, robots = :robots, structured_data = :structured_data, updated_at = :updated_at WHERE page_identifier = :page_identifier");
            if ($stmt !== false) {
                $stmt->execute([
                    'meta_title' => $title,
                    'meta_description' => $desc,
                    'meta_keywords' => $keywords,
                    'og_title' => $ogTitle,
                    'og_description' => $ogDesc,
                    'og_image' => $ogImage,
                    'og_type' => $ogType,
                    'twitter_card' => $twitterCard,
                    'canonical_url' => $canonical,
                    'robots' => $robots,
                    'structured_data' => $structuredData,
                    'updated_at' => $now,
                    'page_identifier' => $page,
                ]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO site_seo_settings (page_identifier, meta_title, meta_description, meta_keywords, og_title, og_description, og_image, og_type, twitter_card, canonical_url, robots, structured_data, created_at, updated_at) VALUES (:page_identifier, :meta_title, :meta_description, :meta_keywords, :og_title, :og_description, :og_image, :og_type, :twitter_card, :canonical_url, :robots, :structured_data, :created_at, :updated_at)");
            if ($stmt !== false) {
                $stmt->execute([
                    'page_identifier' => $page,
                    'meta_title' => $title,
                    'meta_description' => $desc,
                    'meta_keywords' => $keywords,
                    'og_title' => $ogTitle,
                    'og_description' => $ogDesc,
                    'og_image' => $ogImage,
                    'og_type' => $ogType,
                    'twitter_card' => $twitterCard,
                    'canonical_url' => $canonical,
                    'robots' => $robots,
                    'structured_data' => $structuredData,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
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
