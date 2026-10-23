<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\User;
use RuntimeException;

final class ResearchBlogSeeder extends Seeder
{
    private const TENANT = 'default';

    public function run(EntityManager $em): void
    {
        if (!$em->hasTable('blog_posts')) {
            return;
        }

        $admin = $em->findOneBy(User::class, ['username' => (string)($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin')]);
        if (!$admin instanceof User || $admin->id === null) {
            throw new RuntimeException('seed.errors.admin_role_missing');
        }

        $categoryId = $this->seedCategory($em);
        $tagIds = $this->seedTags($em);
        $this->seedPosts($em, (int)$admin->id, $categoryId, $tagIds);
        $this->tagExistingPosts($em, $tagIds);
    }

    private function seedCategory(EntityManager $em): int
    {
        $slug = 'anime-dosyalari';
        $existing = $em->query('blog_categories')
            ->where('tenant_id', self::TENANT)
            ->where('slug', $slug)
            ->first();

        if ($existing !== null) {
            return (int)$existing['id'];
        }

        $now = date('Y-m-d H:i:s');
        return (int)$em->query('blog_categories')->insertGetId([
            'tenant_id' => self::TENANT,
            'name' => (string)__('research_blog.category.name'),
            'slug' => $slug,
            'description' => (string)__('research_blog.category.description'),
            'color' => '#e85d3f',
            'display_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function seedTags(EntityManager $em): array
    {
        $definitions = [
            'analysis' => ['analiz', '#e85d3f'],
            'worldbuilding' => ['dunya-kurulumu', '#3b82f6'],
            'character' => ['karakter-incelemesi', '#8b5cf6'],
            'adaptation' => ['uyarlama', '#06b6d4'],
            'production' => ['yapim-notlari', '#f59e0b'],
            'ethics' => ['etik', '#ef4444'],
            'storytelling' => ['anlati', '#6366f1'],
            'culture' => ['japon-kulturu', '#10b981'],
            'spoiler_free' => ['spoilersiz', '#22c55e'],
        ];

        $ids = [];
        $now = date('Y-m-d H:i:s');

        foreach ($definitions as $key => [$slug, $color]) {
            $existing = $em->query('blog_tags')
                ->where('tenant_id', self::TENANT)
                ->where('slug', $slug)
                ->first();

            if ($existing !== null) {
                $ids[$key] = (int)$existing['id'];
            } else {
                $tagTranslationKey = 'research_blog.tags.' . $key;
                $newId = (int)$em->query('blog_tags')->insertGetId([
                    'tenant_id' => self::TENANT,
                    'name' => (string)__($tagTranslationKey),
                    'slug' => $slug,
                    'color' => $color,
                    'style' => 'light',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $ids[$key] = $newId;
            }
        }

        return $ids;
    }

    private function seedPosts(EntityManager $em, int $adminId, int $categoryId, array $tagIds): void
    {
        $posts = [
            'attack_on_titan' => ['attack-on-titan-ozgurluk-labirenti', 'attack-on-titan-banner.webp', 940, ['analysis', 'worldbuilding', 'ethics', 'spoiler_free']],
            'death_note' => ['death-note-adalet-degil-yetki', 'death-note-banner.webp', 810, ['analysis', 'character', 'ethics', 'storytelling']],
            'naruto' => ['naruto-taninma-arzusundan-bag-kurmaya', 'naruto-banner.webp', 1020, ['character', 'storytelling', 'production', 'spoiler_free']],
            'one_piece' => ['one-piece-uzun-yolculugun-ritmi', 'one-piece-banner.webp', 1180, ['worldbuilding', 'storytelling', 'production', 'spoiler_free']],
            'modern_shonen' => ['demon-slayer-jujutsu-kaisen-modern-shonen', 'jujutsu-kaisen-banner.webp', 1320, ['analysis', 'adaptation', 'storytelling', 'spoiler_free']],
            'spirited_away' => ['spirited-away-ismini-korumak', 'spirited-away-banner.webp', 890, ['analysis', 'culture', 'production', 'storytelling']],
        ];

        $now = date('Y-m-d H:i:s');

        foreach ($posts as $key => [$slug, $cover, $views, $tags]) {
            $existing = $em->query('blog_posts')
                ->where('tenant_id', self::TENANT)
                ->where('slug', $slug)
                ->first();

            if ($existing !== null) {
                continue;
            }

            $contentValues = $this->translations('research_blog.posts.' . $key . '.content');
            $readingTime = max(3, (int)ceil(str_word_count(strip_tags($contentValues['tr'])) / 180));

            $postId = (int)$em->query('blog_posts')->insertGetId([
                'tenant_id' => self::TENANT,
                'author_id' => $adminId,
                'slug' => $slug,
                'status' => 'published',
                'reading_time' => $readingTime,
                'comment_status' => 'open',
                'view_count' => $views,
                'created_at' => $now,
                'updated_at' => $now,
                'published_at' => $now,
            ]);

            $revisionId = (int)$em->query('blog_post_revisions')->insertGetId([
                'post_id' => $postId,
                'revision_number' => 1,
                'author_id' => $adminId,
                'reviewer_id' => $adminId,
                'title' => $this->localized('research_blog.posts.' . $key . '.title'),
                'excerpt' => $this->localized('research_blog.posts.' . $key . '.excerpt'),
                'content' => $this->encodeTranslations($contentValues),
                'cover_image_path' => '/assets/images/community/categories/' . $cover,
                'status' => 'approved',
                'version' => 1,
                'is_ai_generated' => 1,
                'created_at' => $now,
                'updated_at' => $now,
                'reviewed_at' => $now,
            ]);

            $em->query('blog_revision_categories')->insert([
                'revision_id' => $revisionId,
                'category_id' => $categoryId,
            ]);

            foreach ($tags as $tag) {
                $em->query('blog_revision_tags')->insert([
                    'revision_id' => $revisionId,
                    'tag_id' => $tagIds[$tag],
                ]);
            }

            $em->query('blog_posts')
                ->where('id', $postId)
                ->update([
                    'current_revision_id' => $revisionId,
                    'published_revision_id' => $revisionId,
                    'live_revision_id' => $revisionId,
                ]);
        }
    }

    private function tagExistingPosts(EntityManager $em, array $tagIds): void
    {
        $assignments = [
            'evangelionu-bugun-yeniden-izlemek' => ['analysis', 'character', 'adaptation'],
            'psycho-pass-guvenli-toplumun-bedeli' => ['analysis', 'ethics', 'worldbuilding'],
            'tarihi-romantizm-mangalari-neden-etkileyici' => ['analysis', 'culture', 'storytelling'],
            'solo-leveling-mi-omniscient-reader-mi' => ['analysis', 'adaptation', 'worldbuilding'],
            'eleceed-hiz-mizah-bulunmus-aile' => ['character', 'storytelling'],
            'legend-of-the-northern-bladede-sessiz-guc' => ['analysis', 'worldbuilding', 'storytelling'],
        ];

        foreach ($assignments as $slug => $tags) {
            $post = $em->query('blog_posts')
                ->select(['current_revision_id', 'published_revision_id'])
                ->where('tenant_id', self::TENANT)
                ->where('slug', $slug)
                ->first();

            if ($post === null) {
                continue;
            }

            $revisionId = (int)($post['published_revision_id'] ?? $post['current_revision_id'] ?? 0);
            if ($revisionId <= 0) {
                continue;
            }

            foreach ($tags as $tag) {
                $tagId = $tagIds[$tag];
                $alreadyTagged = $em->query('blog_revision_tags')
                    ->where('revision_id', $revisionId)
                    ->where('tag_id', $tagId)
                    ->exists();

                if (!$alreadyTagged) {
                    $em->query('blog_revision_tags')->insert([
                        'revision_id' => $revisionId,
                        'tag_id' => $tagId,
                    ]);
                }
            }
        }
    }

    private function localized(string $key): string
    {
        return $this->encodeTranslations($this->translations($key));
    }

    private function translations(string $key): array
    {
        $values = [];
        foreach (['tr', 'en', 'de'] as $locale) {
            $values[$locale] = (string)__($key, [], $locale);
        }
        return $values;
    }

    private function encodeTranslations(array $values): string
    {
        return (string)json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
