<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\User;
use PDO;
use RuntimeException;

final class ResearchBlogSeeder extends Seeder
{
    private const TENANT = 'default';

    public function run(EntityManager $em): void
    {
        $pdo = $em->getConnection()->getPdo();
        if (!$pdo instanceof PDO || !$this->tableExists($pdo, 'blog_posts')) {
            return;
        }

        $admin = $em->findOneBy(User::class, ['username' => (string)($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin')]);
        if (!$admin instanceof User || $admin->id === null) {
            throw new RuntimeException('seed.errors.admin_role_missing');
        }

        $categoryId = $this->seedCategory($pdo);
        $tagIds = $this->seedTags($pdo);
        $this->seedPosts($pdo, (int)$admin->id, $categoryId, $tagIds);
        $this->tagExistingPosts($pdo, $tagIds);
    }

    private function seedCategory(PDO $pdo): int
    {
        $slug = 'anime-dosyalari';
        $find = $pdo->prepare('SELECT id FROM blog_categories WHERE tenant_id=:tenant_id AND slug=:slug LIMIT 1');
        $find->execute(['tenant_id' => self::TENANT, 'slug' => $slug]);
        $existing = $find->fetchColumn();
        if ($existing !== false) {
            return (int)$existing;
        }

        $now = date('Y-m-d H:i:s');
        $insert = $pdo->prepare('INSERT INTO blog_categories (tenant_id,parent_id,name,slug,description,color,display_order,created_at,updated_at) VALUES (:tenant_id,NULL,:name,:slug,:description,:color,:display_order,:created_at,:updated_at)');
        $insert->execute([
            'tenant_id' => self::TENANT,
            'name' => (string)__('research_blog.category.name'),
            'slug' => $slug,
            'description' => (string)__('research_blog.category.description'),
            'color' => '#e85d3f',
            'display_order' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int)$pdo->lastInsertId();
    }

    private function seedTags(PDO $pdo): array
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
        $find = $pdo->prepare('SELECT id FROM blog_tags WHERE tenant_id=:tenant_id AND slug=:slug LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO blog_tags (tenant_id,name,slug,color,style,created_at,updated_at) VALUES (:tenant_id,:name,:slug,:color,\'light\',:created_at,:updated_at)');
        $ids = [];
        $now = date('Y-m-d H:i:s');

        foreach ($definitions as $key => [$slug, $color]) {
            $find->execute(['tenant_id' => self::TENANT, 'slug' => $slug]);
            $id = $find->fetchColumn();
            if ($id === false) {
                $tagTranslationKey = 'research_blog.tags.' . $key;
                $insert->execute([
                    'tenant_id' => self::TENANT,
                    'name' => (string)__($tagTranslationKey),
                    'slug' => $slug,
                    'color' => $color,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $id = $pdo->lastInsertId();
            }
            $ids[$key] = (int)$id;
        }
        return $ids;
    }

    private function seedPosts(PDO $pdo, int $adminId, int $categoryId, array $tagIds): void
    {
        $posts = [
            'attack_on_titan' => ['attack-on-titan-ozgurluk-labirenti', 'attack-on-titan-banner.webp', 940, ['analysis', 'worldbuilding', 'ethics', 'spoiler_free']],
            'death_note' => ['death-note-adalet-degil-yetki', 'death-note-banner.webp', 810, ['analysis', 'character', 'ethics', 'storytelling']],
            'naruto' => ['naruto-taninma-arzusundan-bag-kurmaya', 'naruto-banner.webp', 1020, ['character', 'storytelling', 'production', 'spoiler_free']],
            'one_piece' => ['one-piece-uzun-yolculugun-ritmi', 'one-piece-banner.webp', 1180, ['worldbuilding', 'storytelling', 'production', 'spoiler_free']],
            'modern_shonen' => ['demon-slayer-jujutsu-kaisen-modern-shonen', 'jujutsu-kaisen-banner.webp', 1320, ['analysis', 'adaptation', 'storytelling', 'spoiler_free']],
            'spirited_away' => ['spirited-away-ismini-korumak', 'spirited-away-banner.webp', 890, ['analysis', 'culture', 'production', 'storytelling']],
        ];
        $findPost = $pdo->prepare('SELECT id FROM blog_posts WHERE tenant_id=:tenant_id AND slug=:slug LIMIT 1');
        $insertPost = $pdo->prepare('INSERT INTO blog_posts (tenant_id,author_id,slug,status,reading_time,comment_status,view_count,created_at,updated_at,published_at) VALUES (:tenant_id,:author_id,:slug,\'published\',:reading_time,\'open\',:view_count,:created_at,:updated_at,:published_at)');
        $insertRevision = $pdo->prepare('INSERT INTO blog_post_revisions (post_id,revision_number,author_id,reviewer_id,title,excerpt,content,cover_image_path,status,version,is_ai_generated,created_at,updated_at,reviewed_at) VALUES (:post_id,1,:author_id,:reviewer_id,:title,:excerpt,:content,:cover_image_path,\'approved\',1,1,:created_at,:updated_at,:reviewed_at)');
        $linkCategory = $pdo->prepare('INSERT INTO blog_revision_categories (revision_id,category_id) VALUES (:revision_id,:category_id)');
        $linkTag = $pdo->prepare('INSERT INTO blog_revision_tags (revision_id,tag_id) VALUES (:revision_id,:tag_id)');
        $publish = $pdo->prepare('UPDATE blog_posts SET current_revision_id=:current_revision_id,published_revision_id=:published_revision_id,live_revision_id=:live_revision_id WHERE id=:post_id');
        $now = date('Y-m-d H:i:s');

        foreach ($posts as $key => [$slug, $cover, $views, $tags]) {
            $findPost->execute(['tenant_id' => self::TENANT, 'slug' => $slug]);
            if ($findPost->fetchColumn() !== false) {
                continue;
            }
            $contentValues = $this->translations('research_blog.posts.' . $key . '.content');
            $readingTime = max(3, (int)ceil(str_word_count(strip_tags($contentValues['tr'])) / 180));
            $insertPost->execute([
                'tenant_id' => self::TENANT,
                'author_id' => $adminId,
                'slug' => $slug,
                'reading_time' => $readingTime,
                'view_count' => $views,
                'created_at' => $now,
                'updated_at' => $now,
                'published_at' => $now,
            ]);
            $postId = (int)$pdo->lastInsertId();
            $insertRevision->execute([
                'post_id' => $postId,
                'author_id' => $adminId,
                'reviewer_id' => $adminId,
                'title' => $this->localized('research_blog.posts.' . $key . '.title'),
                'excerpt' => $this->localized('research_blog.posts.' . $key . '.excerpt'),
                'content' => $this->encodeTranslations($contentValues),
                'cover_image_path' => '/assets/images/community/categories/' . $cover,
                'created_at' => $now,
                'updated_at' => $now,
                'reviewed_at' => $now,
            ]);
            $revisionId = (int)$pdo->lastInsertId();
            $linkCategory->execute(['revision_id' => $revisionId, 'category_id' => $categoryId]);
            foreach ($tags as $tag) {
                $linkTag->execute(['revision_id' => $revisionId, 'tag_id' => $tagIds[$tag]]);
            }
            $publish->execute([
                'current_revision_id' => $revisionId,
                'published_revision_id' => $revisionId,
                'live_revision_id' => $revisionId,
                'post_id' => $postId,
            ]);
        }
    }

    private function tagExistingPosts(PDO $pdo, array $tagIds): void
    {
        $assignments = [
            'evangelionu-bugun-yeniden-izlemek' => ['analysis', 'character', 'adaptation'],
            'psycho-pass-guvenli-toplumun-bedeli' => ['analysis', 'ethics', 'worldbuilding'],
            'tarihi-romantizm-mangalari-neden-etkileyici' => ['analysis', 'culture', 'storytelling'],
            'solo-leveling-mi-omniscient-reader-mi' => ['analysis', 'adaptation', 'worldbuilding'],
            'eleceed-hiz-mizah-bulunmus-aile' => ['character', 'storytelling'],
            'legend-of-the-northern-bladede-sessiz-guc' => ['analysis', 'worldbuilding', 'storytelling'],
        ];
        $revision = $pdo->prepare('SELECT COALESCE(p.published_revision_id,p.current_revision_id) FROM blog_posts p WHERE p.tenant_id=:tenant_id AND p.slug=:slug LIMIT 1');
        $exists = $pdo->prepare('SELECT 1 FROM blog_revision_tags WHERE revision_id=:revision_id AND tag_id=:tag_id LIMIT 1');
        $insert = $pdo->prepare('INSERT INTO blog_revision_tags (revision_id,tag_id) VALUES (:revision_id,:tag_id)');

        foreach ($assignments as $slug => $tags) {
            $revision->execute(['tenant_id' => self::TENANT, 'slug' => $slug]);
            $revisionId = $revision->fetchColumn();
            if ($revisionId === false) {
                continue;
            }
            foreach ($tags as $tag) {
                $values = ['revision_id' => (int)$revisionId, 'tag_id' => $tagIds[$tag]];
                $exists->execute($values);
                if ($exists->fetchColumn() === false) {
                    $insert->execute($values);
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

    private function tableExists(PDO $pdo, string $table): bool
    {
        try {
            $pdo->query('SELECT 1 FROM `' . $table . '` WHERE 1=0');
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
