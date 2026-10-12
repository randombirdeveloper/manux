<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use Database\Seeders\DatabaseSeeder;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use PDO;
use PHPUnit\Framework\TestCase;

final class CommunityTaxonomySeedTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $pdo = $connection->getPdo();
        self::assertInstanceOf(PDO::class, $pdo);
        (new CreateBlogTablesMigration())->up($pdo);
        (new DatabaseSeeder())->run(new EntityManager($connection));
        $this->pdo = $pdo;
    }

    public function testFlatLocalizedTaxonomyIsSeeded(): void
    {
        self::assertSame(7, (int)$this->pdo->query('SELECT COUNT(*) FROM category_sections WHERE is_active=1')->fetchColumn());
        self::assertSame(56, (int)$this->pdo->query("SELECT COUNT(*) FROM categories WHERE stable_key IS NOT NULL AND is_active=1 AND deleted_at IS NULL")->fetchColumn());
        self::assertSame(0, (int)$this->pdo->query("SELECT COUNT(*) FROM categories WHERE stable_key IS NOT NULL AND parent_id IS NOT NULL")->fetchColumn());
        self::assertSame(20, (int)$this->pdo->query("SELECT COUNT(*) FROM categories WHERE section_key='anime_titles' AND icon_type='image'")->fetchColumn());
        self::assertSame(168, (int)$this->pdo->query('SELECT COUNT(*) FROM category_translations')->fetchColumn());
    }

    public function testAnimeImagesAndLocalizedSlugsAreComplete(): void
    {
        $rows = $this->pdo->query("SELECT image,banner_image,image_alt FROM categories WHERE section_key='anime_titles'")->fetchAll(PDO::FETCH_ASSOC);
        self::assertCount(20, $rows);
        foreach ($rows as $row) {
            self::assertNotEmpty($row['image']);
            self::assertNotEmpty($row['banner_image']);
            self::assertStringContainsString('"tr"', (string)$row['image_alt']);
        }

        $locales = $this->pdo->query("SELECT COUNT(DISTINCT locale) FROM category_translations WHERE category_id=(SELECT id FROM categories WHERE stable_key='anime.attack_on_titan')")->fetchColumn();
        self::assertSame(3, (int)$locales);
    }

    public function testResearchPostsHaveCategoriesAndTags(): void
    {
        $postCount = (int)$this->pdo->query("SELECT COUNT(*) FROM blog_posts WHERE slug IN ('attack-on-titan-ozgurluk-labirenti','death-note-adalet-degil-yetki','naruto-taninma-arzusundan-bag-kurmaya','one-piece-uzun-yolculugun-ritmi','demon-slayer-jujutsu-kaisen-modern-shonen','spirited-away-ismini-korumak')")->fetchColumn();
        self::assertSame(6, $postCount);

        $untagged = (int)$this->pdo->query("SELECT COUNT(*) FROM blog_posts p JOIN blog_post_revisions r ON r.id=p.published_revision_id LEFT JOIN blog_revision_tags rt ON rt.revision_id=r.id WHERE p.slug IN ('attack-on-titan-ozgurluk-labirenti','death-note-adalet-degil-yetki','naruto-taninma-arzusundan-bag-kurmaya','one-piece-uzun-yolculugun-ritmi','demon-slayer-jujutsu-kaisen-modern-shonen','spirited-away-ismini-korumak') GROUP BY p.id HAVING COUNT(rt.tag_id)=0")->fetchColumn();
        self::assertSame(0, $untagged);
        self::assertSame(9, (int)$this->pdo->query("SELECT COUNT(*) FROM blog_tags WHERE tenant_id='default'")->fetchColumn());
    }
}
