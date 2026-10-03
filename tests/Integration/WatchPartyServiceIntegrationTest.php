<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Infrastructure\Persistence\DatabaseWatchPartyRepository;
use App\Services\WatchPartyService;
use PHPUnit\Framework\TestCase;

final class WatchPartyServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private WatchPartyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/139_create_watch_parties_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM watch_party_chat WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM watch_party_participants WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM watch_parties WHERE tenant_id = 'default'");

        $repo = new DatabaseWatchPartyRepository($this->connection);
        $this->service = new WatchPartyService($repo);
    }

    public function testCreatePartyAndJoin(): void
    {
        $party = $this->service->createParty(1, [
            'title' => 'Frieren Episode 1 Watch Party',
            'anime_id' => 999,
            'episode_number' => 1,
            'media_url' => 'https://stream.example.com/frieren-ep1.mp4',
        ], 'default');

        self::assertGreaterThan(0, $party['id']);
        self::assertSame('Frieren Episode 1 Watch Party', $party['title']);
        self::assertSame(1, $party['is_active']);

        $joined = $this->service->joinParty((int)$party['id'], 2, 'default');
        self::assertTrue($joined);

        $state = $this->service->getPartyState((int)$party['id'], 'default');
        self::assertSame(2, $state['participant_count']);
    }

    public function testSyncPlaybackStateAndSendChat(): void
    {
        $party = $this->service->createParty(1, [
            'title' => 'Jujutsu Kaisen S2 Watch Party',
            'anime_id' => 888,
        ], 'default');
        $partyId = (int)$party['id'];

        $sync = $this->service->syncPlaybackState($partyId, 1, 'playing', 124.50, 'default');
        self::assertSame('playing', $sync['playback_state']);
        self::assertSame(124.50, $sync['current_timestamp_sec']);

        $chat = $this->service->sendChatMessage($partyId, 1, 'This fight animation is insane!', 124.50, 'default');
        self::assertGreaterThan(0, $chat['id']);
        self::assertSame('This fight animation is insane!', $chat['message']);

        $messages = $this->service->getPartyMessages($partyId, 'default');
        self::assertCount(1, $messages);
        self::assertSame('This fight animation is insane!', $messages[0]['message']);
    }
}
