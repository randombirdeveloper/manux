<?php

declare(strict_types=1);

namespace Tests\Integration\Seo;

use App\Seo\SeoDataPreloader;
use PDO;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class SeoDataPreloaderTest extends TestCase
{
    private PDO $pdo;
    private SeoDataPreloader $preloader;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE thread_seo (id INTEGER PRIMARY KEY, thread_id INTEGER, meta_title TEXT, meta_description TEXT)');
        $this->pdo->exec('CREATE TABLE category_seo (id INTEGER PRIMARY KEY, category_id INTEGER, meta_title TEXT, meta_description TEXT)');
        $this->pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, email TEXT, avatar TEXT)');

        $this->pdo->exec("INSERT INTO thread_seo (thread_id, meta_title, meta_description) VALUES (10, 'T10 Title', 'T10 Desc'), (20, 'T20 Title', 'T20 Desc')");
        $this->pdo->exec("INSERT INTO category_seo (category_id, meta_title, meta_description) VALUES (5, 'C5 Title', 'C5 Desc')");
        $this->pdo->exec("INSERT INTO users (id, username, email, avatar) VALUES (1, 'user1', 'u1@test.com', 'av1.png')");

        $this->preloader = new SeoDataPreloader($this->pdo);
    }

    public function testPreloadThreadSeoBatch(): void
    {
        $res = $this->preloader->preloadThreadSeo([10, 20, 99]);

        $this->assertCount(2, $res);
        $this->assertArrayHasKey(10, $res);
        $this->assertArrayHasKey(20, $res);
        $this->assertSame('T10 Title', $res[10]['meta_title']);
        $this->assertSame('T20 Desc', $res[20]['meta_description']);
    }

    public function testPreloadCategorySeoBatch(): void
    {
        $res = $this->preloader->preloadCategorySeo([5, 8]);

        $this->assertCount(1, $res);
        $this->assertArrayHasKey(5, $res);
        $this->assertSame('C5 Title', $res[5]['meta_title']);
    }

    public function testPreloadUsersBatch(): void
    {
        $res = $this->preloader->preloadUsers([1, 404]);

        $this->assertCount(1, $res);
        $this->assertSame('user1', $res[1]['username']);
    }

    public function testEmptyIdsReturnEmptyArray(): void
    {
        $this->assertSame([], $this->preloader->preloadThreadSeo([]));
        $this->assertSame([], $this->preloader->preloadCategorySeo([]));
        $this->assertSame([], $this->preloader->preloadUsers([]));
    }
}
