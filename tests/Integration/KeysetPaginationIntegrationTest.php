<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Shared\Application\Pagination\KeysetCursor;
use PDO;
use PHPUnit\Framework\TestCase;

final class KeysetPaginationIntegrationTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec('CREATE TABLE threads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_id INTEGER NOT NULL DEFAULT 1,
            title TEXT NOT NULL,
            created_at TEXT NOT NULL
        )');

        for ($i = 1; $i <= 25; $i++) {
            $second = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $createdAt = "2026-09-01 10:00:{$second}";
            $this->pdo->exec("INSERT INTO threads (tenant_id, title, created_at) VALUES (1, 'Thread {$i}', '{$createdAt}')");
        }
    }

    public function testFirstPageAndSubsequentPageWithKeysetCursor(): void
    {
        $limit = 10;
        $stmt = $this->pdo->prepare('SELECT id, title, created_at FROM threads WHERE tenant_id = 1 ORDER BY created_at DESC, id DESC LIMIT :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $firstPage = $stmt->fetchAll(PDO::FETCH_ASSOC);

        self::assertCount(10, $firstPage);
        self::assertSame(25, (int)$firstPage[0]['id']);
        self::assertSame(16, (int)$firstPage[9]['id']);

        $lastItem = $firstPage[9];
        $cursor = new KeysetCursor((string)$lastItem['created_at'], (int)$lastItem['id']);
        $encodedCursor = $cursor->encode();

        $decodedCursor = KeysetCursor::decode($encodedCursor);
        self::assertNotNull($decodedCursor);
        self::assertSame((int)$lastItem['id'], $decodedCursor->id);
        self::assertSame((string)$lastItem['created_at'], $decodedCursor->createdAt);

        $stmt2 = $this->pdo->prepare('SELECT id, title, created_at FROM threads WHERE tenant_id = 1 AND (created_at < :created_at OR (created_at = :created_at AND id < :id)) ORDER BY created_at DESC, id DESC LIMIT :limit');
        $stmt2->bindValue(':created_at', $decodedCursor->createdAt, PDO::PARAM_STR);
        $stmt2->bindValue(':id', $decodedCursor->id, PDO::PARAM_INT);
        $stmt2->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt2->execute();
        $secondPage = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        self::assertCount(10, $secondPage);
        self::assertSame(15, (int)$secondPage[0]['id']);
        self::assertSame(6, (int)$secondPage[9]['id']);
    }
}
