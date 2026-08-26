<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Realtime\MercureDriver;
use App\Search\MeilisearchDriver;

final class RealtimeAndSearchDriversTest extends TestCase
{
    public function testMercureDriverConfigurationAndPublish(): void
    {
        $driver = new MercureDriver('http://mercure.test:80/.well-known/mercure', 'jwt_secret_token');
        
        // MercureDriver publish will attempt cURL call to unreachable host or non-existent endpoint and return false gracefully
        $result = $driver->publish('https://forum.local/topics/thread-1', ['message' => 'New reply posted']);
        assert(is_bool($result), 'Mercure publish should return boolean');
        assert($result === false, 'Publish to offline hub should return false');
    }

    public function testMeilisearchDriverConfigurationAndMethods(): void
    {
        $driver = new MeilisearchDriver([
            'host' => 'http://meilisearch.test:7700/',
            'key' => 'customKey123',
        ]);

        assert($driver->getHost() === 'http://meilisearch.test:7700', 'Host should trim trailing slash');
        assert($driver->getKey() === 'customKey123', 'Key should match configuration');

        $indexResult = $driver->index('threads', '1', ['title' => 'Test']);
        assert(is_bool($indexResult), 'Index method should return boolean');
        assert($indexResult === false, 'Indexing against offline meilisearch host should return false');

        $searchResults = $driver->search('threads', 'test query');
        assert(is_array($searchResults), 'Search method should return array');
        assert(empty($searchResults), 'Search against offline host should return empty array');
    }
}
