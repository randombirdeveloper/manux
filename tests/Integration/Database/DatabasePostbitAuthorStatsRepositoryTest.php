<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Domain\Entities\UserPrivacySetting;
use App\Infrastructure\Persistence\DatabasePostbitAuthorStatsRepository;
use PDO;
use PHPUnit\Framework\TestCase;

final class DatabasePostbitAuthorStatsRepositoryTest extends TestCase
{
    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->pdo->exec("
            CREATE TABLE user_privacy_settings (
                user_id INTEGER PRIMARY KEY,
                profile_visibility TEXT DEFAULT 'everyone',
                dm_privacy TEXT DEFAULT 'everyone',
                birthday_visibility TEXT DEFAULT 'everyone',
                friends_visibility TEXT DEFAULT 'everyone',
                show_profile_visitors INTEGER DEFAULT 1
            );
            CREATE TABLE user_friendships (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                requester_id INTEGER,
                addressee_id INTEGER,
                status INTEGER DEFAULT 0
            );
            CREATE TABLE mal_user_profiles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER UNIQUE,
                mal_username TEXT,
                anime_count INTEGER DEFAULT 0,
                manga_count INTEGER DEFAULT 0,
                mean_score REAL DEFAULT 0.0
            );
            CREATE TABLE media_custom_lists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                visibility TEXT DEFAULT 'public'
            );
            CREATE TABLE media_tier_lists (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                visibility TEXT DEFAULT 'public'
            );
            CREATE TABLE bookmark_collections (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER,
                name TEXT
            );
        ");
    }

    public function testEnrichBatchWithEmptyAuthorIdsReturnsEmpty(): void
    {
        $repo = new DatabasePostbitAuthorStatsRepository($this->pdo);
        $result = $repo->fetchAuthorStatsBatch([]);
        $this->assertSame([], $result);
    }

    public function testEnrichBatchDefaultPublicStats(): void
    {
        $this->pdo->exec("
            INSERT INTO mal_user_profiles (user_id, mal_username, anime_count, manga_count, mean_score)
            VALUES (10, 'otaku10', 120, 45, 8.5);
            INSERT INTO media_custom_lists (user_id, visibility) VALUES (10, 'public'), (10, 'public');
            INSERT INTO media_tier_lists (user_id, visibility) VALUES (10, 'public');
            INSERT INTO bookmark_collections (user_id, name) VALUES (10, 'Favorites');
        ");

        $repo = new DatabasePostbitAuthorStatsRepository($this->pdo);
        $result = $repo->fetchAuthorStatsBatch([10], 0, false);

        $this->assertArrayHasKey(10, $result);
        $stats = $result[10];

        $this->assertSame(10, $stats['user_id']);
        $this->assertSame(120, $stats['anime_count']);
        $this->assertSame(45, $stats['manga_count']);
        $this->assertEqualsWithDelta(8.5, $stats['mean_score'], 0.001);
        $this->assertSame(2, $stats['custom_lists_count']);
        $this->assertSame(1, $stats['tier_lists_count']);
        $this->assertSame(1, $stats['bookmarks_count']);
        $this->assertTrue($stats['can_view_stats']);
        $this->assertTrue($stats['has_media_stats']);
        $this->assertTrue($stats['has_list_stats']);
    }

    public function testEnrichBatchRespectsPrivateProfileVisibility(): void
    {
        $this->pdo->exec("
            INSERT INTO user_privacy_settings (user_id, profile_visibility)
            VALUES (20, '" . UserPrivacySetting::PRIVACY_NOBODY . "');
            INSERT INTO mal_user_profiles (user_id, mal_username, anime_count, manga_count, mean_score)
            VALUES (20, 'private_user', 50, 20, 7.0);
        ");

        $repo = new DatabasePostbitAuthorStatsRepository($this->pdo);

        $guestResult = $repo->fetchAuthorStatsBatch([20], 0, false);
        $this->assertFalse($guestResult[20]['can_view_stats']);

        $selfResult = $repo->fetchAuthorStatsBatch([20], 20, false);
        $this->assertTrue($selfResult[20]['can_view_stats']);

        $adminResult = $repo->fetchAuthorStatsBatch([20], 999, true);
        $this->assertTrue($adminResult[20]['can_view_stats']);
    }

    public function testEnrichBatchRespectsFriendsOnlyVisibility(): void
    {
        $this->pdo->exec("
            INSERT INTO user_privacy_settings (user_id, profile_visibility)
            VALUES (30, '" . UserPrivacySetting::PRIVACY_FRIENDS . "');
            INSERT INTO user_friendships (requester_id, addressee_id, status)
            VALUES (30, 40, 1);
        ");

        $repo = new DatabasePostbitAuthorStatsRepository($this->pdo);

        $strangerResult = $repo->fetchAuthorStatsBatch([30], 50, false);
        $this->assertFalse($strangerResult[30]['can_view_stats']);

        $friendResult = $repo->fetchAuthorStatsBatch([30], 40, false);
        $this->assertTrue($friendResult[30]['can_view_stats']);
    }

    public function testEnrichBatchFiltersPrivateCustomListsForStrangers(): void
    {
        $this->pdo->exec("
            INSERT INTO media_custom_lists (user_id, visibility)
            VALUES (60, 'public'), (60, 'private'), (60, 'private');
        ");

        $repo = new DatabasePostbitAuthorStatsRepository($this->pdo);

        $strangerResult = $repo->fetchAuthorStatsBatch([60], 70, false);
        $this->assertSame(1, $strangerResult[60]['custom_lists_count']);

        $ownerResult = $repo->fetchAuthorStatsBatch([60], 60, false);
        $this->assertSame(3, $ownerResult[60]['custom_lists_count']);

        $adminResult = $repo->fetchAuthorStatsBatch([60], 999, true);
        $this->assertSame(3, $adminResult[60]['custom_lists_count']);
    }
}
