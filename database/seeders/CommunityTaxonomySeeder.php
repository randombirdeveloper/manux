<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;

final class CommunityTaxonomySeeder extends Seeder
{
    private const LOCALES = ['tr', 'en', 'de'];

    public function run(EntityManager $em): void
    {
        $config = require dirname(__DIR__, 2) . '/config/community_taxonomy.php';
        $this->seedSections($em, $config['sections']);
        $categoryIds = $this->seedCategories($em, $config['categories']);
        $this->migrateLegacyCategories($em, $categoryIds);
        $this->seedCommunitySettings($em);
    }

    private function seedSections(EntityManager $em, array $sections): void
    {
        $now = date('Y-m-d H:i:s');
        foreach ($sections as $stableKey => $definition) {
            $values = [
                'stable_key' => $stableKey,
                'name' => $this->localized('community_taxonomy.sections.' . $stableKey . '.name'),
                'description' => $this->localized('community_taxonomy.sections.' . $stableKey . '.description'),
                'order_position' => (int)$definition['order'],
                'updated_at' => $now,
            ];
            $exists = $em->query('category_sections')->where('stable_key', $stableKey)->exists();
            if (!$exists) {
                $em->query('category_sections')->insert($values + ['is_active' => 1, 'created_at' => $now]);
            } else {
                $em->query('category_sections')->where('stable_key', $stableKey)->update($values + ['is_active' => 1]);
            }
        }
    }

    private function seedCategories(EntityManager $em, array $definitions): array
    {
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

            $existing = $em->query('categories')->where('stable_key', $stableKey)->first();
            if ($existing === null) {
                $existing = $em->query('categories')
                    ->where('slug', $slug)
                    ->where(function ($qb) {
                        $qb->whereNull('stable_key')->orWhere('stable_key', '');
                    })
                    ->first();
            }

            if ($existing === null) {
                $categoryId = (int)$em->query('categories')->insertGetId($values + [
                    'parent_id' => null,
                    'is_active' => 1,
                    'access_type' => 'whitelist',
                    'allowed_content_types' => 'forum,blog,list',
                    'is_adult' => 0,
                    'is_qa_mode' => 0,
                    'auto_close_after_days' => 0,
                    'created_at' => $now,
                ]);
            } else {
                $categoryId = (int)$existing['id'];
                if ((string)$existing['slug'] !== $slug) {
                    $this->seedSlugAlias($em, $categoryId, (string)$existing['slug'], null, $now);
                }
                $em->query('categories')->where('id', $categoryId)->update($values + [
                    'parent_id' => null,
                    'is_active' => 1,
                    'allowed_content_types' => 'forum,blog,list',
                    'is_adult' => 0,
                ]);
            }

            $ids[$stableKey] = $categoryId;
            $this->seedTranslations($em, $categoryId, $translations, $fallbackSlug, $now);
        }

        return $ids;
    }

    private function seedTranslations(EntityManager $em, int $categoryId, array $translations, string $fallbackSlug, string $now): void
    {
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
            $exists = $em->query('category_translations')
                ->where('category_id', $categoryId)
                ->where('locale', $locale)
                ->exists();

            if (!$exists) {
                $em->query('category_translations')->insert($values + ['created_at' => $now]);
            } else {
                $em->query('category_translations')
                    ->where('category_id', $categoryId)
                    ->where('locale', $locale)
                    ->update($values);
            }
            $this->seedSlugAlias($em, $categoryId, $slug, $locale, $now);
        }
    }

    private function seedSlugAlias(EntityManager $em, int $categoryId, string $slug, ?string $locale, string $now): void
    {
        if ($slug === '' || !$em->hasTable('category_slug_aliases')) {
            return;
        }
        $exists = $em->query('category_slug_aliases')->where('slug', $slug)->exists();
        if ($exists) {
            return;
        }
        $em->query('category_slug_aliases')->insert([
            'category_id' => $categoryId,
            'slug' => $slug,
            'locale' => $locale,
            'created_at' => $now,
        ]);
    }

    private function migrateLegacyCategories(EntityManager $em, array $categoryIds): void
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

        foreach ($map as $legacySlug => $stableKey) {
            $legacy = $em->query('categories')->where('slug', $legacySlug)->first();
            $targetId = $categoryIds[$stableKey] ?? null;
            if ($legacy === null || $targetId === null || (int)$legacy['id'] === $targetId || (string)($legacy['stable_key'] ?? '') !== '') {
                continue;
            }
            $legacyId = (int)$legacy['id'];
            $em->query('threads')->where('category_id', $legacyId)->update(['category_id' => $targetId]);
            $this->seedSlugAlias($em, $targetId, $legacySlug, 'tr', $now);
            $em->query('categories')->where('id', $legacyId)->update([
                'is_active' => 0,
                'deleted_at' => null,
                'updated_at' => $now,
            ]);
        }
    }

    private function seedCommunitySettings(EntityManager $em): void
    {
        $settings = [
            'community_hero_image' => '/assets/images/community/anime-community-hero.webp',
            'category_empty_visibility' => 'last',
            'category_promotion_threshold' => '25',
            'category_default_content_types' => 'forum,blog,list',
        ];
        foreach ($settings as $key => $value) {
            $data = ['key_name' => $key, 'value_text' => $value, 'updated_at' => date('Y-m-d H:i:s')];
            $exists = $em->query('system_settings')->where('key_name', $key)->exists();
            if (!$exists) {
                $em->query('system_settings')->insert($data);
            } else {
                $em->query('system_settings')->where('key_name', $key)->update($data);
            }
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
}
