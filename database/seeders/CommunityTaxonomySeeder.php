<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Database\Seeder;
use PDO;

final class CommunityTaxonomySeeder extends Seeder
{
    private const LOCALES = ['tr', 'en', 'de'];

    public function run(EntityManager $em): void
    {
        $pdo = $em->getConnection()->getPdo();
        $config = require dirname(__DIR__, 2) . '/config/community_taxonomy.php';
        $this->seedSections($pdo, $config['sections']);
        $categoryIds = $this->seedCategories($pdo, $config['categories']);
        $this->migrateLegacyCategories($pdo, $categoryIds);
        $this->seedCommunitySettings($pdo);
    }

    private function seedSections(PDO|MemoryPdo $pdo, array $sections): void
    {
        $now = date('Y-m-d H:i:s');
        $find = $pdo->prepare('SELECT id FROM category_sections WHERE stable_key = :stable_key LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO category_sections (stable_key,name,description,order_position,is_active,created_at,updated_at) VALUES (:stable_key,:name,:description,:order_position,1,:created_at,:updated_at)');
        $update = $pdo->prepare('UPDATE category_sections SET name=:name,description=:description,order_position=:order_position,is_active=1,updated_at=:updated_at WHERE stable_key=:stable_key');

        foreach ($sections as $stableKey => $definition) {
            $values = [
                'stable_key' => $stableKey,
                'name' => $this->localized('community_taxonomy.sections.' . $stableKey . '.name'),
                'description' => $this->localized('community_taxonomy.sections.' . $stableKey . '.description'),
                'order_position' => (int)$definition['order'],
                'updated_at' => $now,
            ];
            $find->execute(['stable_key' => $stableKey]);
            if ($find->fetchColumn() === false) {
                $insert->execute($values + ['created_at' => $now]);
            } else {
                $update->execute($values);
            }
        }
    }

    private function seedCategories(PDO|MemoryPdo $pdo, array $definitions): array
    {
        $findByKey = $pdo->prepare('SELECT id,slug FROM categories WHERE stable_key=:stable_key LIMIT 1');
        $findBySlug = $pdo->prepare('SELECT id,slug FROM categories WHERE slug=:slug AND (stable_key IS NULL OR stable_key=\'\') LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO categories (stable_key,section_key,name,slug,description,parent_id,icon,icon_type,layout_type,order_position,is_active,access_type,image,banner_image,image_alt,allowed_content_types,is_adult,is_qa_mode,is_popular,auto_close_after_days,created_at,updated_at) VALUES (:stable_key,:section_key,:name,:slug,:description,NULL,:icon,:icon_type,:layout_type,:order_position,1,\'whitelist\',:image,:banner_image,:image_alt,\'forum,blog,list\',0,0,:is_popular,0,:created_at,:updated_at)');
        $update = $pdo->prepare('UPDATE categories SET stable_key=:stable_key,section_key=:section_key,name=:name,slug=:slug,description=:description,parent_id=NULL,icon=:icon,icon_type=:icon_type,layout_type=:layout_type,order_position=:order_position,is_active=1,image=:image,banner_image=:banner_image,image_alt=:image_alt,allowed_content_types=\'forum,blog,list\',is_adult=0,is_popular=:is_popular,updated_at=:updated_at WHERE id=:id');
        $ids = [];
        $sectionPositions = [];
        $now = date('Y-m-d H:i:s');

        foreach ($definitions as $definition) {
            [$stableKey, $sectionKey, $fallbackSlug, $icon] = $definition;
            $asset = $definition[4] ?? null;
            $translationKey = str_replace('.', '_', $stableKey);
            $translations = $this->categoryTranslations($translationKey);
            $slug = $this->slugify($translations['tr']['name'], $fallbackSlug);
            $sectionPositions[$sectionKey] = ($sectionPositions[$sectionKey] ?? 0) + 1;
            $image = $asset === null ? null : '/assets/images/community/categories/' . $asset . '.webp';
            $banner = $asset === null ? null : '/assets/images/community/categories/' . $asset . '-banner.webp';
            $values = [
                'stable_key' => $stableKey,
                'section_key' => $sectionKey,
                'name' => $this->encodeTranslations($this->translationColumn($translations, 'name')),
                'slug' => $slug,
                'description' => $this->encodeTranslations($this->translationColumn($translations, 'description')),
                'icon' => $icon,
                'icon_type' => $asset === null ? 'fontawesome' : 'image',
                'layout_type' => $asset === null ? 'large' : 'visual',
                'order_position' => $sectionPositions[$sectionKey],
                'image' => $image,
                'banner_image' => $banner,
                'image_alt' => $this->encodeTranslations($this->translationColumn($translations, 'image_alt')),
                'is_popular' => $asset === null ? 0 : 1,
                'updated_at' => $now,
            ];

            $findByKey->execute(['stable_key' => $stableKey]);
            $existing = $findByKey->fetch(PDO::FETCH_ASSOC);
            if ($existing === false) {
                $findBySlug->execute(['slug' => $slug]);
                $existing = $findBySlug->fetch(PDO::FETCH_ASSOC);
            }

            if ($existing === false) {
                $insert->execute($values + ['created_at' => $now]);
                $categoryId = (int)$pdo->lastInsertId();
            } else {
                $categoryId = (int)$existing['id'];
                if ((string)$existing['slug'] !== $slug) {
                    $this->seedSlugAlias($pdo, $categoryId, (string)$existing['slug'], null, $now);
                }
                $update->execute($values + ['id' => $categoryId]);
            }

            $ids[$stableKey] = $categoryId;
            $this->seedTranslations($pdo, $categoryId, $translations, $fallbackSlug, $now);
        }

        return $ids;
    }

    private function seedTranslations(PDO|MemoryPdo $pdo, int $categoryId, array $translations, string $fallbackSlug, string $now): void
    {
        $find = $pdo->prepare('SELECT id FROM category_translations WHERE category_id=:category_id AND locale=:locale LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO category_translations (category_id,locale,name,description,slug,seo_title,seo_description,image_alt,created_at,updated_at) VALUES (:category_id,:locale,:name,:description,:slug,:seo_title,:seo_description,:image_alt,:created_at,:updated_at)');
        $update = $pdo->prepare('UPDATE category_translations SET name=:name,description=:description,slug=:slug,seo_title=:seo_title,seo_description=:seo_description,image_alt=:image_alt,updated_at=:updated_at WHERE category_id=:category_id AND locale=:locale');

        foreach ($translations as $locale => $translation) {
            $slug = $this->slugify($translation['name'], $fallbackSlug);
            $values = [
                'category_id' => $categoryId,
                'locale' => $locale,
                'name' => $translation['name'],
                'description' => $translation['description'],
                'slug' => $slug,
                'seo_title' => $translation['name'] . ' | Manux',
                'seo_description' => $translation['description'],
                'image_alt' => $translation['image_alt'],
                'updated_at' => $now,
            ];
            $find->execute(['category_id' => $categoryId, 'locale' => $locale]);
            if ($find->fetchColumn() === false) {
                $insert->execute($values + ['created_at' => $now]);
            } else {
                $update->execute($values);
            }
            $this->seedSlugAlias($pdo, $categoryId, $slug, $locale, $now);
        }
    }

    private function seedSlugAlias(PDO|MemoryPdo $pdo, int $categoryId, string $slug, ?string $locale, string $now): void
    {
        if ($slug === '' || !$this->tableExists($pdo, 'category_slug_aliases')) {
            return;
        }
        $find = $pdo->prepare('SELECT id FROM category_slug_aliases WHERE slug=:slug LIMIT 1');
        $find->execute(['slug' => $slug]);
        if ($find->fetchColumn() !== false) {
            return;
        }
        $insert = $pdo->prepare('INSERT INTO category_slug_aliases (category_id,slug,locale,created_at) VALUES (:category_id,:slug,:locale,:created_at)');
        $insert->execute(['category_id' => $categoryId, 'slug' => $slug, 'locale' => $locale, 'created_at' => $now]);
    }

    private function migrateLegacyCategories(PDO|MemoryPdo $pdo, array $categoryIds): void
    {
        $map = [
            'general-discussion' => 'community.general',
            'announcements' => 'community.announcements',
            'software-tech' => 'technology.programming',
            'help-support' => 'community.guides',
            'manux-merkezi' => 'community.general',
            'anime-dunyasi' => 'anime.general',
            'manga-manhwa' => 'anime.manga',
            'listeler-topluluk' => 'anime.recommendations',
            'topluluk-yasam' => 'community.general',
            'tanisma-yeni-uyeler' => 'community.introductions',
            'forum-onerileri-geri-bildirim' => 'community.feedback',
            'naruto-evreni' => 'anime.naruto',
            'bleach-evreni' => 'anime.bleach',
            'shounen-aksiyon' => 'anime.general',
            'seinen-psikolojik' => 'anime.analysis',
            'anime-onerileri' => 'anime.recommendations',
            'manga-rehberi-klasikler' => 'anime.manga',
            'manhwa-webtoon' => 'anime.webtoon',
            'manga-webtoon-onerileri' => 'anime.recommendations',
            'tier-listeler' => 'anime.analysis',
            'izleme-okuma-gunlukleri' => 'anime.other',
            'konu-disi-kafe' => 'community.general',
            'teknoloji-oyun' => 'technology.gadgets',
            'cizim-yaratici-tasarim' => 'anime.fanworks',
        ];
        $now = date('Y-m-d H:i:s');
        $find = $pdo->prepare('SELECT id,stable_key FROM categories WHERE slug=:slug LIMIT 1');
        $moveThreads = $pdo->prepare('UPDATE threads SET category_id=:new_id WHERE category_id=:old_id');
        $deactivate = $pdo->prepare('UPDATE categories SET is_active=0,deleted_at=NULL,updated_at=:updated_at WHERE id=:id');

        foreach ($map as $legacySlug => $stableKey) {
            $find->execute(['slug' => $legacySlug]);
            $legacy = $find->fetch(PDO::FETCH_ASSOC);
            $targetId = $categoryIds[$stableKey] ?? null;
            if ($legacy === false || $targetId === null || (int)$legacy['id'] === $targetId || (string)($legacy['stable_key'] ?? '') !== '') {
                continue;
            }
            $legacyId = (int)$legacy['id'];
            $moveThreads->execute(['new_id' => $targetId, 'old_id' => $legacyId]);
            $this->seedSlugAlias($pdo, $targetId, $legacySlug, 'tr', $now);
            $deactivate->execute(['updated_at' => $now, 'id' => $legacyId]);
        }
    }

    private function seedCommunitySettings(PDO|MemoryPdo $pdo): void
    {
        $settings = [
            'community_hero_image' => '/assets/images/community/anime-community-hero.webp',
            'category_empty_visibility' => 'last',
            'category_promotion_threshold' => '25',
            'category_default_content_types' => 'forum,blog,list',
        ];
        $find = $pdo->prepare('SELECT key_name FROM system_settings WHERE key_name=:key_name LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO system_settings (key_name,value_text,updated_at) VALUES (:key_name,:value_text,:updated_at)');
        $update = $pdo->prepare('UPDATE system_settings SET value_text=:value_text,updated_at=:updated_at WHERE key_name=:key_name');
        foreach ($settings as $key => $value) {
            $data = ['key_name' => $key, 'value_text' => $value, 'updated_at' => date('Y-m-d H:i:s')];
            $find->execute(['key_name' => $key]);
            ($find->fetchColumn() === false ? $insert : $update)->execute($data);
        }
    }

    private function categoryTranslations(string $translationKey): array
    {
        $translations = [];
        foreach (self::LOCALES as $locale) {
            $nameKey = 'community_taxonomy.categories.' . $translationKey . '.name';
            $descriptionKey = 'community_taxonomy.categories.' . $translationKey . '.description';
            $name = (string)__($nameKey, [], $locale);
            $description = (string)__($descriptionKey, [], $locale);
            $translations[$locale] = [
                'name' => $name,
                'description' => $description,
                'image_alt' => $name,
            ];
        }
        return $translations;
    }

    private function localized(string $key): string
    {
        $values = [];
        foreach (self::LOCALES as $locale) {
            $values[$locale] = (string)__($key, [], $locale);
        }
        return $this->encodeTranslations($values);
    }

    private function encodeTranslations(array $values): string
    {
        return (string)json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function translationColumn(array $translations, string $column): array
    {
        $values = [];
        foreach ($translations as $locale => $translation) {
            $values[$locale] = (string)($translation[$column] ?? '');
        }
        return $values;
    }

    private function slugify(string $value, string $fallback): string
    {
        $ascii = function_exists('transliterator_transliterate')
            ? \transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $value)
            : strtolower(strtr($value, ['ı' => 'i', 'İ' => 'i', 'ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c']));
        $normalized = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', (string)$ascii));
        $slug = trim($normalized, '-');
        return $slug !== '' ? $slug : $fallback;
    }

    private function tableExists(PDO|MemoryPdo $pdo, string $table): bool
    {
        if ($pdo instanceof MemoryPdo) {
            return $pdo->hasTable($table);
        }

        try {
            $pdo->query('SELECT 1 FROM `' . $table . '` WHERE 1=0');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
