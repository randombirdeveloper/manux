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
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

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
        $title = htmlspecialchars((string)($seo['meta_title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars((string)($seo['meta_description'] ?? ''), ENT_QUOTES, 'UTF-8');
        $keywords = htmlspecialchars((string)($seo['meta_keywords'] ?? ''), ENT_QUOTES, 'UTF-8');

        $seoTitleLabel = htmlspecialchars(__('plugins.thread_seo.meta_title'));
        $seoDescLabel = htmlspecialchars(__('plugins.thread_seo.meta_description'));
        $seoKeywordsLabel = htmlspecialchars(__('plugins.thread_seo.meta_keywords'));
        $sectionTitle = htmlspecialchars(__('plugins.thread_seo.section_title'));

        return "<div class='bg-dark-surface border border-dark-border rounded-xl p-5 my-4 space-y-4 shadow-sm'>
            <h4 class='text-sm font-bold text-white flex items-center gap-2 m-0 border-b border-dark-border/60 pb-3'>
                <i class='fa-solid fa-magnifying-glass-chart text-brand-500'></i>
                <span>{$sectionTitle}</span>
            </h4>
            <div>
                <label class='block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2'>{$seoTitleLabel}</label>
                <input type='text' name='seo_meta_title' value='{$title}' placeholder='Custom SEO Title' class='w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:border-brand-500 transition-colors'>
            </div>
            <div>
                <label class='block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2'>{$seoDescLabel}</label>
                <textarea name='seo_meta_description' rows='2' placeholder='Custom SEO Description' class='w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:border-brand-500 transition-colors'>{$desc}</textarea>
            </div>
            <div>
                <label class='block text-xs font-bold text-dark-muted uppercase tracking-wider mb-2'>{$seoKeywordsLabel}</label>
                <input type='text' name='seo_meta_keywords' value='{$keywords}' placeholder='keyword1, keyword2, keyword3' class='w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:border-brand-500 transition-colors'>
            </div>
        </div>";
    }
}
