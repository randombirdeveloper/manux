<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use PDO;
use PHPUnit\Framework\TestCase;

final class ContentFormatMigrationIntegrationTest extends TestCase
{
    public function testMigrationAppliesColumnsSuccessfully(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec('CREATE TABLE threads (id INTEGER PRIMARY KEY, title TEXT, content TEXT)');
        $pdo->exec('CREATE TABLE posts (id INTEGER PRIMARY KEY, thread_id INTEGER, content TEXT)');
        $pdo->exec('CREATE TABLE thread_drafts (id INTEGER PRIMARY KEY, user_id INTEGER, content TEXT)');
        $pdo->exec('CREATE TABLE post_revisions (id INTEGER PRIMARY KEY, post_id INTEGER, old_content TEXT, new_content TEXT)');

        $migration = FileLoader::load(Path::base('database/migrations/152_add_content_format_to_threads_posts_drafts_revisions.php'));
        $migration->up($pdo);

        $threadCols = $pdo->query('PRAGMA table_info(threads)')->fetchAll(PDO::FETCH_ASSOC);
        $threadColNames = array_column($threadCols, 'name');
        self::assertContains('content_format', $threadColNames);

        $postCols = $pdo->query('PRAGMA table_info(posts)')->fetchAll(PDO::FETCH_ASSOC);
        $postColNames = array_column($postCols, 'name');
        self::assertContains('content_format', $postColNames);

        $draftCols = $pdo->query('PRAGMA table_info(thread_drafts)')->fetchAll(PDO::FETCH_ASSOC);
        $draftColNames = array_column($draftCols, 'name');
        self::assertContains('content_format', $draftColNames);

        $revCols = $pdo->query('PRAGMA table_info(post_revisions)')->fetchAll(PDO::FETCH_ASSOC);
        $revColNames = array_column($revCols, 'name');
        self::assertContains('content_format', $revColNames);
    }
}
