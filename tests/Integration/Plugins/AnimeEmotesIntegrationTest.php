<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmote;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteCategory;
use App\Plugins\AnimeEmotesPlugin\Infrastructure\Migrations\CreateAnimeEmotesTables;
use App\Plugins\AnimeEmotesPlugin\Infrastructure\Persistence\PdoAnimeEmoteRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class AnimeEmotesIntegrationTest extends TestCase
{
    private PDO $pdo;
    private CreateAnimeEmotesTables $migration;
    private PdoAnimeEmoteRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $this->migration = new CreateAnimeEmotesTables();
        $this->migration->up($this->pdo);
        $this->repository = new PdoAnimeEmoteRepository(null, $this->pdo);
    }

    protected function tearDown(): void
    {
        $this->migration->down($this->pdo);
        parent::tearDown();
    }

    public function testMigrationCreatesTablesSuccessfully(): void
    {
        $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='anime_emotes'");
        self::assertNotFalse($stmt->fetchColumn());

        $catStmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='anime_emote_categories'");
        self::assertNotFalse($catStmt->fetchColumn());
    }

    public function testCategoryAndEmoteLifecycle(): void
    {
        $category = new AnimeEmoteCategory(
            tenantId: 'default',
            name: 'Ghibli',
            slug: 'ghibli',
            icon: 'fa-solid fa-leaf',
            orderNum: 1
        );
        $savedCat = $this->repository->saveCategory($category);
        self::assertNotNull($savedCat->id);

        $categories = $this->repository->findAllCategories('default');
        self::assertCount(1, $categories);
        self::assertSame('Ghibli', $categories[0]->name);

        $emote = new AnimeEmote(
            tenantId: 'default',
            categoryId: $savedCat->id,
            code: ':totoro_leaf:',
            name: 'Totoro Leaf',
            type: 'emoji',
            url: '/uploads/emotes/default/totoro.webp',
            width: 32,
            height: 32
        );
        $savedEmote = $this->repository->save($emote);
        self::assertNotNull($savedEmote->id);

        $found = $this->repository->findByCode('default', ':totoro_leaf:');
        self::assertNotNull($found);
        self::assertSame('Totoro Leaf', $found->name);
        self::assertSame($savedCat->id, $found->categoryId);

        $byCat = $this->repository->findByCategory('default', $savedCat->id);
        self::assertCount(1, $byCat);

        $this->repository->deleteCategory($savedCat->id, 'default');
        $updatedEmote = $this->repository->findById($savedEmote->id, 'default');
        self::assertNotNull($updatedEmote);
        self::assertNull($updatedEmote->categoryId);

        $this->repository->delete($savedEmote->id, 'default');
        self::assertNull($this->repository->findById($savedEmote->id, 'default'));
    }

    public function testMigrationDownDropsTables(): void
    {
        $this->migration->down($this->pdo);

        $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='anime_emotes'");
        self::assertFalse($stmt->fetchColumn());
    }
}
