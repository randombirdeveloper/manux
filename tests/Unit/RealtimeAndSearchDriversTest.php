<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Manux\Extension\MercureRealtime\MercureDriver;
use Manux\Extension\MeilisearchSearch\MeilisearchDriver;
use App\Application\Data\HttpResponse;
use Tests\Fixtures\HttpClientFake;

final class RealtimeAndSearchDriversTest extends TestCase
{
    public function testMercureDriverConfigurationAndPublish(): void
    {
        $client = new HttpClientFake(new HttpResponse(503, ''));
        $driver = new MercureDriver([
            'enabled' => true,
            'url' => 'https://mercure.example.test/.well-known/mercure',
            'secret' => 'test-secret-key-value-with-32-bytes',
        ], $client);
        $result = $driver->publish('https://forum.local/topics/thread-1', ['message' => 'New reply posted']);
        $this->assertTrue(is_bool($result), 'Mercure publish should return boolean');
        $this->assertTrue($result === false, 'Publish to offline hub should return false');
        $this->assertStringContainsString('Authorization: Bearer', implode(' ', $client->requests[0]['headers']));
    }

    public function testMeilisearchDriverConfigurationAndMethods(): void
    {
        $driver = new MeilisearchDriver([
            'host' => 'http://meilisearch.test:7700/',
            'key' => 'customKey123',
        ]);

        $this->assertTrue($driver->getHost() === 'http://meilisearch.test:7700', 'Host should trim trailing slash');
        $this->assertTrue($driver->getKey() === 'customKey123', 'Key should match configuration');

        $indexResult = $driver->index('threads', '1', ['title' => 'Test']);
        $this->assertTrue(is_bool($indexResult), 'Index method should return boolean');
        $this->assertTrue($indexResult === false, 'Indexing against offline meilisearch host should return false');

        $searchResults = $driver->search('threads', 'test query');
        $this->assertTrue(is_array($searchResults), 'Search method should return array');
        $this->assertTrue(empty($searchResults), 'Search against offline host should return empty array');
    }
}
