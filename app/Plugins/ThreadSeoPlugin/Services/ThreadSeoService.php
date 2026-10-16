<?php

declare(strict_types=1);

namespace App\Plugins\ThreadSeoPlugin\Services;

use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;
use App\View\Form\ThemeInputRenderer;

class ThreadSeoService
{
    private const STOPWORDS = [
        've', 'ile', 'bir', 'bu', 'şu', 'o', 'için', 'gibi', 'kadar', 'daha',
        'çok', 'en', 'ama', 'fakat', 'ancak', 'lakin', 'veya', 'ya', 'yahut',
        'da', 'de', 'ki', 'mi', 'mı', 'mu', 'mü', 'ne', 'nasıl', 'neden',
        'niçin', 'niye', 'kim', 'hangi', 'nereye', 'nerede', 'nereden', 'her',
        'hiç', 'hiçbir', 'bazı', 'tüm', 'bütün', 'olan', 'olarak', 'oldu',
        'olur', 'olup', 'olmak', 'olması', 'var', 'yok', 'değil', 'ben', 'sen',
        'biz', 'siz', 'onlar', 'bana', 'sana', 'bize', 'size', 'bunu', 'şunu',
        'onu', 'böyle', 'şöyle', 'öyle', 'sonra', 'önce', 'üzere', 'göre',
        'karşı', 'rağmen', 'doğru', 'beri', 'ait', 'ise', 'hem', 'bile',
        'sadece', 'yalnız', 'acaba', 'belki', 'çünkü', 'eğer', 'kez', 'defa',
        'şey', '아', 'the', 'and', 'for', 'that', 'this', 'with', 'from', 'your',
        'have', 'has', 'had', 'are', 'was', 'were', 'will', 'would', 'can',
        'could', 'should', 'not', 'but', 'what', 'all', 'when', 'where', 'who',
        'which', 'there', 'their', 'they', 'them', 'then', 'than', 'into',
        'about', 'more', 'some', 'such', 'only', 'other', 'new', 'one', 'two',
        'may', 'out', 'use', 'how', 'our', 'you', 'his', 'her', 'its', 'der',
        'die', 'das', 'und', 'den', 'von', 'zu', 'mit', 'sich', 'auf', 'für',
        'ist', 'im', 'dem', 'nicht', 'ein', 'eine', 'als', 'auch', 'es', 'an',
        'http', 'https', 'www', 'com', 'org', 'net', 'quot', 'amp', 'nbsp',
    ];

    private ?SeoMetadataRepositoryInterface $repository;

    public function __construct(mixed $repository = null)
    {
        if ($repository instanceof SeoMetadataRepositoryInterface) {
            $this->repository = $repository;
        } elseif ($repository !== null) {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository', $repository);
            $this->repository = $created instanceof SeoMetadataRepositoryInterface ? $created : null;
        } elseif (function_exists('app') && app()->has(SeoMetadataRepositoryInterface::class)) {
            $this->repository = app(SeoMetadataRepositoryInterface::class);
        } else {
            $created = \App\Infrastructure\Persistence\RepositoryFactory::create('App\Modules\Experience\Infrastructure\Persistence\DatabaseSeoMetadataRepository', null);
            $this->repository = $created instanceof SeoMetadataRepositoryInterface ? $created : null;
        }
    }

    public function getSeoForThread(int $threadId): ?array
    {
        return $this->repository?->findThreadSeo($threadId);
    }

    public function saveSeoForThread(int $threadId, array $data): void
    {
        $this->repository?->saveThreadSeo($threadId, $data);
    }

    public function deleteSeoForThread(int $threadId): void
    {
        $this->repository?->deleteThreadSeo($threadId);
    }

    public function renderHeadMeta(int $threadId): string
    {
        $seo = $this->getSeoForThread($threadId) ?? [];

        $ogType = !empty($seo['og_type']) ? $seo['og_type'] : 'article';
        $twitterCard = !empty($seo['twitter_card']) ? $seo['twitter_card'] : 'summary_large_image';
        $canonicalUrl = !empty($seo['canonical_url']) ? $seo['canonical_url'] : route_path('threads.show', ['id' => $threadId]);

        $html = '';
        $html .= '<meta property="og:type" content="' . htmlspecialchars($ogType, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<meta name="twitter:card" content="' . htmlspecialchars($twitterCard, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        $html .= '<link rel="canonical" href="' . htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') . '">' . "\n";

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
        if (!empty($seo['og_image'])) {
            $html .= '<meta property="og:image" content="' . htmlspecialchars($seo['og_image'], ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }

        return $html;
    }

    public function renderFormFields(?int $threadId = null): string
    {
        $seo = $threadId !== null ? $this->getSeoForThread($threadId) : null;
        $title = trim((string)($seo['meta_title'] ?? ''));
        $desc = trim((string)($seo['meta_description'] ?? ''));
        $keywords = trim((string)($seo['meta_keywords'] ?? ''));

        $seoTitleLabel = (string)__('plugins.thread_seo.meta_title');
        $seoDescLabel = (string)__('plugins.thread_seo.meta_description');
        $seoKeywordsLabel = (string)__('plugins.thread_seo.meta_keywords');
        $sectionTitle = (string)__('plugins.thread_seo.section_title');

        $titleInput = ThemeInputRenderer::text('seo_meta_title', $title, [
            'id' => 'inputSeoMetaTitle',
            'icon' => 'fa-solid fa-heading',
            'maxlength' => 70,
            'placeholder' => __('plugins.thread_seo.meta_title_placeholder'),
            'data-seo-field' => 'title',
            'data-seo-auto' => $title === '' ? 'true' : 'false',
            'class' => 'thread-composer__seo-input',
        ]);
        $titleCounter = '<span class="thread-composer__seo-counter" id="seoThreadTitleCount">' . mb_strlen($title) . ' / 70</span>';
        $titleGroup = '<div class="thread-composer__seo-group">'
            . ThemeInputRenderer::group($seoTitleLabel, $titleInput)
            . $titleCounter
            . '</div>';

        $keywordsInput = ThemeInputRenderer::text('seo_meta_keywords', $keywords, [
            'id' => 'inputSeoMetaKeywords',
            'icon' => 'fa-solid fa-tags',
            'placeholder' => __('plugins.thread_seo.meta_keywords_placeholder'),
            'data-seo-field' => 'keywords',
            'data-seo-auto' => $keywords === '' ? 'true' : 'false',
            'class' => 'thread-composer__seo-input',
        ]);
        $keywordsGroup = '<div class="thread-composer__seo-group">'
            . ThemeInputRenderer::group($seoKeywordsLabel, $keywordsInput)
            . '</div>';

        $descInput = ThemeInputRenderer::textarea('seo_meta_description', $desc, 2, [
            'id' => 'inputSeoMetaDesc',
            'icon' => 'fa-solid fa-align-left',
            'maxlength' => 160,
            'placeholder' => __('plugins.thread_seo.meta_description_placeholder'),
            'data-seo-field' => 'description',
            'data-seo-auto' => $desc === '' ? 'true' : 'false',
            'class' => 'thread-composer__seo-textarea',
        ]);
        $descCounter = '<span class="thread-composer__seo-counter" id="seoThreadDescCount">' . mb_strlen($desc) . ' / 160</span>';
        $descGroup = '<div class="thread-composer__seo-group thread-composer__seo-group--full">'
            . ThemeInputRenderer::group($seoDescLabel, $descInput)
            . $descCounter
            . '</div>';

        $fieldsHtml = '<div class="thread-composer__seo-grid">'
            . $titleGroup
            . $keywordsGroup
            . '</div>'
            . $descGroup;

        return ThemeInputRenderer::card(
            $sectionTitle,
            'fa-solid fa-magnifying-glass-chart',
            $fieldsHtml,
            ['class' => 'thread-composer__seo-card']
        );
    }

    public static function resolveSeoPayload(string $title, string $content, array $input = []): array
    {
        $rawTitle = trim((string)($input['seo_meta_title'] ?? $input['meta_title'] ?? ''));
        $rawDesc = trim((string)($input['seo_meta_description'] ?? $input['meta_description'] ?? ''));
        $rawKeywords = trim((string)($input['seo_meta_keywords'] ?? $input['meta_keywords'] ?? ''));

        return [
            'meta_title' => $rawTitle !== '' ? self::generateMetaTitle($rawTitle) : self::generateMetaTitle($title),
            'meta_description' => $rawDesc !== '' ? self::generateMetaDescription($rawDesc, $title) : self::generateMetaDescription($content, $title),
            'meta_keywords' => $rawKeywords !== '' ? $rawKeywords : self::extractTopKeywords($title, $content),
            'canonical_url' => trim((string)($input['seo_canonical_url'] ?? $input['canonical_url'] ?? '')),
            'og_image' => trim((string)($input['seo_og_image'] ?? $input['og_image'] ?? '')),
        ];
    }

    public static function generateMetaTitle(string $title, int $maxLength = 70): string
    {
        $clean = self::stripToPlainText($title);
        if ($clean === '') {
            return '';
        }
        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }
        return rtrim(mb_substr($clean, 0, $maxLength));
    }

    public static function generateMetaDescription(string $content, string $fallbackTitle = '', int $maxLength = 160): string
    {
        $clean = self::stripToPlainText($content);
        if ($clean === '') {
            $clean = self::stripToPlainText($fallbackTitle);
        }
        if ($clean === '') {
            return '';
        }
        if (mb_strlen($clean) <= $maxLength) {
            return $clean;
        }
        $slice = mb_substr($clean, 0, $maxLength - 3);
        $lastSpace = mb_strrpos($slice, ' ');
        if ($lastSpace !== false && $lastSpace > (int)(($maxLength - 3) * 0.6)) {
            $slice = mb_substr($slice, 0, $lastSpace);
        }
        return rtrim($slice, " \t\n\r\0\x0B.,;:-") . '...';
    }

    public static function extractTopKeywords(string $title, string $content, int $limit = 7): string
    {
        $combined = self::stripToPlainText($title) . ' ' . self::stripToPlainText($title) . ' ' . self::stripToPlainText($content);
        $lower = str_replace(['İ', 'I'], ['i', 'ı'], $combined);
        $lower = mb_strtolower($lower, 'UTF-8');

        preg_match_all('/[\p{L}\p{N}]{3,}/u', $lower, $matches);
        $words = $matches[0] ?? [];
        if ($words === []) {
            return '';
        }

        $stopMap = array_fill_keys(self::STOPWORDS, true);
        $counts = [];
        foreach ($words as $word) {
            if (is_numeric($word) || isset($stopMap[$word])) {
                continue;
            }
            $counts[$word] = ($counts[$word] ?? 0) + 1;
        }

        if ($counts === []) {
            return '';
        }

        arsort($counts);
        return implode(', ', array_slice(array_keys($counts), 0, $limit));
    }

    private static function stripToPlainText(string $raw): string
    {
        if ($raw === '') {
            return '';
        }
        $withoutBbcode = preg_replace('/\[\/?[a-zA-Z0-9_=-]+(?:\s+[^\]]*)?\]/u', ' ', $raw) ?? $raw;
        $decoded = html_entity_decode(strip_tags($withoutBbcode), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $withoutUrls = preg_replace('/https?:\/\/\S+/iu', ' ', $decoded) ?? $decoded;
        return trim(preg_replace('/\s+/u', ' ', $withoutUrls) ?? $withoutUrls);
    }
}
