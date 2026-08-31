<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Services;

use App\Database\Connection;
use PDO;

class ThreadSeoService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getSeoForThread(int $threadId): ?array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM thread_seo_metadata WHERE thread_id = :thread_id LIMIT 1");
        if ($stmt === false) {
            return null;
        }

        $stmt->execute(['thread_id' => $threadId]);
        $row = $stmt->fetch();

        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int)($row['id'] ?? 0),
            'thread_id' => (int)($row['thread_id'] ?? 0),
            'meta_title' => (string)($row['meta_title'] ?? ''),
            'meta_description' => (string)($row['meta_description'] ?? ''),
            'meta_keywords' => (string)($row['meta_keywords'] ?? ''),
            'canonical_url' => (string)($row['canonical_url'] ?? ''),
            'og_image' => (string)($row['og_image'] ?? ''),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    public function saveSeoForThread(int $threadId, array $data): void
    {
        $pdo = $this->connection->getPdo();
        $existing = $this->getSeoForThread($threadId);
        $now = date('Y-m-d H:i:s');

        $title = trim((string)($data['meta_title'] ?? ''));
        $desc = trim((string)($data['meta_description'] ?? ''));
        $keywords = trim((string)($data['meta_keywords'] ?? ''));
        $canonical = trim((string)($data['canonical_url'] ?? ''));
        $ogImage = trim((string)($data['og_image'] ?? ''));

        if ($existing !== null) {
            $stmt = $pdo->prepare("UPDATE thread_seo_metadata SET meta_title = :meta_title, meta_description = :meta_description, meta_keywords = :meta_keywords, canonical_url = :canonical_url, og_image = :og_image, updated_at = :updated_at WHERE thread_id = :thread_id");
            if ($stmt !== false) {
                $stmt->execute([
                    'meta_title' => $title,
                    'meta_description' => $desc,
                    'meta_keywords' => $keywords,
                    'canonical_url' => $canonical,
                    'og_image' => $ogImage,
                    'updated_at' => $now,
                    'thread_id' => $threadId,
                ]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO thread_seo_metadata (thread_id, meta_title, meta_description, meta_keywords, canonical_url, og_image, created_at, updated_at) VALUES (:thread_id, :meta_title, :meta_description, :meta_keywords, :canonical_url, :og_image, :created_at, :updated_at)");
            if ($stmt !== false) {
                $stmt->execute([
                    'thread_id' => $threadId,
                    'meta_title' => $title,
                    'meta_description' => $desc,
                    'meta_keywords' => $keywords,
                    'canonical_url' => $canonical,
                    'og_image' => $ogImage,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function deleteSeoForThread(int $threadId): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM thread_seo_metadata WHERE thread_id = :thread_id");
        if ($stmt !== false) {
            $stmt->execute(['thread_id' => $threadId]);
        }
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
