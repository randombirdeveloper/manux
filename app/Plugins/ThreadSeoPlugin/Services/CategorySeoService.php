<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Services;

use App\Database\Connection;

class CategorySeoService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getSeoForCategory(int $categoryId): ?array
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("SELECT * FROM category_seo_metadata WHERE category_id = :category_id LIMIT 1");
            if ($stmt === false) {
                return null;
            }

            $stmt->execute(['category_id' => $categoryId]);
            $row = $stmt->fetch();

            if (!is_array($row)) {
                return null;
            }

            return [
                'id' => (int)($row['id'] ?? 0),
                'category_id' => (int)($row['category_id'] ?? 0),
                'meta_title' => (string)($row['meta_title'] ?? ''),
                'meta_description' => (string)($row['meta_description'] ?? ''),
                'meta_keywords' => (string)($row['meta_keywords'] ?? ''),
                'canonical_url' => (string)($row['canonical_url'] ?? ''),
                'og_image' => (string)($row['og_image'] ?? ''),
                'robots_control' => (string)($row['robots_control'] ?? 'index, follow'),
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ];
        } catch (\Throwable $e) {
            $e->getMessage();
            return null;
        }
    }

    public function saveSeoForCategory(int $categoryId, array $data): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $existing = $this->getSeoForCategory($categoryId);
            $now = date('Y-m-d H:i:s');

            $title = trim((string)($data['seo_meta_title'] ?? $data['meta_title'] ?? ''));
            $desc = trim((string)($data['seo_meta_description'] ?? $data['meta_description'] ?? ''));
            $keywords = trim((string)($data['seo_meta_keywords'] ?? $data['meta_keywords'] ?? ''));
            $canonical = trim((string)($data['seo_canonical_url'] ?? $data['canonical_url'] ?? ''));
            $ogImage = trim((string)($data['seo_og_image'] ?? $data['og_image'] ?? ''));
            $robots = trim((string)($data['seo_robots_control'] ?? $data['robots_control'] ?? 'index, follow'));

            if ($existing !== null) {
                $stmt = $pdo->prepare("UPDATE category_seo_metadata SET meta_title = :meta_title, meta_description = :meta_description, meta_keywords = :meta_keywords, canonical_url = :canonical_url, og_image = :og_image, robots_control = :robots_control, updated_at = :updated_at WHERE category_id = :category_id");
                if ($stmt !== false) {
                    $stmt->execute([
                        'meta_title' => $title,
                        'meta_description' => $desc,
                        'meta_keywords' => $keywords,
                        'canonical_url' => $canonical,
                        'og_image' => $ogImage,
                        'robots_control' => $robots,
                        'updated_at' => $now,
                        'category_id' => $categoryId,
                    ]);
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO category_seo_metadata (category_id, meta_title, meta_description, meta_keywords, canonical_url, og_image, robots_control, created_at, updated_at) VALUES (:category_id, :meta_title, :meta_description, :meta_keywords, :canonical_url, :og_image, :robots_control, :created_at, :updated_at)");
                if ($stmt !== false) {
                    $stmt->execute([
                        'category_id' => $categoryId,
                        'meta_title' => $title,
                        'meta_description' => $desc,
                        'meta_keywords' => $keywords,
                        'canonical_url' => $canonical,
                        'og_image' => $ogImage,
                        'robots_control' => $robots,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }
    }

    public function deleteSeoForCategory(int $categoryId): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("DELETE FROM category_seo_metadata WHERE category_id = :category_id");
            if ($stmt !== false) {
                $stmt->execute(['category_id' => $categoryId]);
            }
        } catch (\Throwable $e) {
            $e->getMessage();
        }
    }

    public function renderHeadMeta(int $categoryId): string
    {
        $seo = $this->getSeoForCategory($categoryId);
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
        if (!empty($seo['robots_control'])) {
            $html .= '<meta name="robots" content="' . htmlspecialchars($seo['robots_control'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        return $html;
    }

    public function renderFormFields(?int $categoryId = null): string
    {
        $seo = $categoryId !== null ? $this->getSeoForCategory($categoryId) : null;
        $title = (string)($seo['meta_title'] ?? '');
        $desc = (string)($seo['meta_description'] ?? '');
        $keywords = (string)($seo['meta_keywords'] ?? '');
        $canonical = (string)($seo['canonical_url'] ?? '');
        $ogImage = (string)($seo['og_image'] ?? '');
        $robots = (string)($seo['robots_control'] ?? 'index, follow');

        $html = "
<div class='bg-dark-surface border border-dark-border/60 rounded-2xl p-6 sm:p-7 shadow-sm space-y-6'>
    <div class='flex items-center justify-between pb-4 border-b border-dark-border/60'>
        <div class='flex items-center gap-3'>
            <div class='w-9 h-9 rounded-xl bg-brand-500/10 text-brand-500 flex items-center justify-center text-base shrink-0'>
                <i class='fa-solid fa-magnifying-glass-chart'></i>
            </div>
            <div>
                <h3 class='text-sm font-bold text-dark-text m-0'>SEO & Arama Motoru Optimizasyonu</h3>
                <p class='text-[11px] text-dark-muted m-0 mt-0.5'>Kategorinizin Google arama sonuçları ve sosyal medya görünümünü yönetin</p>
            </div>
        </div>
        <span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-500/15 text-brand-400 border border-brand-500/30'>SEO Modülü</span>
    </div>

    <!-- LIVE GOOGLE SERP PREVIEW -->
    <div class='bg-dark-bg/80 border border-dark-border/60 rounded-xl p-4 space-y-1 font-sans shadow-inner'>
        <span class='text-[10px] uppercase font-bold text-dark-muted tracking-wider block mb-1'>Google Arama Sonucu Önizlemesi</span>
        <div class='text-emerald-400 text-xs truncate font-mono' id='seoSerpUrl'>https://site.com/kategori/cat-slug</div>
        <div class='text-brand-400 font-bold text-sm truncate hover:underline cursor-pointer' id='seoSerpTitle'>" . htmlspecialchars($title ?: 'Kategori Başlığı | Site Adı') . "</div>
        <div class='text-dark-muted text-xs line-clamp-2 leading-relaxed' id='seoSerpDesc'>" . htmlspecialchars($desc ?: 'Bu kategoride açılan konular ve tartışmalar listelenir...') . "</div>
    </div>

    <div class='grid grid-cols-1 md:grid-cols-2 gap-6'>
        <!-- Meta Title -->
        <div>
            <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center justify-between'>
                <span>SEO Meta Başlığı</span>
                <span class='text-[10px] text-dark-muted font-normal' id='seoTitleCount'>0 / 60</span>
            </label>
            <input type='text' name='seo_meta_title' id='inputSeoMetaTitle' value='" . htmlspecialchars($title) . "' placeholder='Örn: En Yeni Yazılım ve Kodlama Forum Konuları'
                   class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner'>
        </div>

        <!-- Meta Keywords -->
        <div>
            <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2'>
                <span>SEO Anahtar Kelimeler (Virgülle Ayırın)</span>
            </label>
            <input type='text' name='seo_meta_keywords' id='inputSeoMetaKeywords' value='" . htmlspecialchars($keywords) . "' placeholder='Örn: forum, yazilim, kodlama, python, php'
                   class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner'>
        </div>
    </div>

    <!-- Meta Description -->
    <div>
        <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center justify-between'>
            <span>SEO Meta Açıklaması</span>
            <span class='text-[10px] text-dark-muted font-normal' id='seoDescCount'>0 / 160</span>
        </label>
        <textarea name='seo_meta_description' id='inputSeoMetaDesc' rows='2' placeholder='Örn: Yazılım ve teknoloji dünyasındaki en güncel gelişmeleri, eğitim videolarını ve soru-cevap konularını keşfedin.'
                  class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner'>" . htmlspecialchars($desc) . "</textarea>
    </div>

    <!-- Advanced Fields Toggle / Grid -->
    <div class='grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-dark-border/40'>
        <!-- Canonical URL -->
        <div>
            <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2'>Canonical (Kanonik) URL</label>
            <input type='url' name='seo_canonical_url' value='" . htmlspecialchars($canonical) . "' placeholder='https://...'
                   class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors'>
        </div>

        <!-- OG Image -->
        <div>
            <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2'>Social OpenGraph Görseli</label>
            <input type='text' name='seo_og_image' value='" . htmlspecialchars($ogImage) . "' placeholder='https://.../og-banner.jpg'
                   class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors'>
        </div>

        <!-- Robots Index Control -->
        <div>
            <label class='block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2'>Robots İndeks Durumu</label>
            <select name='seo_robots_control' class='w-full bg-dark-bg border border-dark-border/60 rounded-xl px-3.5 py-2 text-xs text-dark-text focus:outline-none focus:border-brand-500 transition-colors'>
                <option value='index, follow'" . ($robots === 'index, follow' ? " selected" : "") . ">Index, Follow (İndekslensin)</option>
                <option value='noindex, follow'" . ($robots === 'noindex, follow' ? " selected" : "") . ">Noindex, Follow (Aramada Çıkmasın)</option>
                <option value='noindex, nofollow'" . ($robots === 'noindex, nofollow' ? " selected" : "") . ">Noindex, Nofollow (Tam Gizli)</option>
            </select>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const titleInp = document.getElementById('inputSeoMetaTitle');
    const descInp = document.getElementById('inputSeoMetaDesc');
    const serpTitle = document.getElementById('seoSerpTitle');
    const serpDesc = document.getElementById('seoSerpDesc');
    const titleCount = document.getElementById('seoTitleCount');
    const descCount = document.getElementById('seoDescCount');

    function updateSerp() {
        if (titleInp && serpTitle) {
            const val = titleInp.value.trim();
            serpTitle.textContent = val || 'Kategori Başlığı | Site Adı';
            if (titleCount) titleCount.textContent = val.length + ' / 60';
        }
        if (descInp && serpDesc) {
            const val = descInp.value.trim();
            serpDesc.textContent = val || 'Bu kategoride açılan konular ve tartışmalar listelenir...';
            if (descCount) descCount.textContent = val.length + ' / 160';
        }
    }

    if (titleInp) titleInp.addEventListener('input', updateSerp);
    if (descInp) descInp.addEventListener('input', updateSerp);
    updateSerp();
});
</script>
";
        return $html;
    }
}
