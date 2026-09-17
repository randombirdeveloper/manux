<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Search\SearchNormalizer;
use App\Http\Controllers\Api\V1\InstantSearchApiController;
use App\Search\SearchManager;
use App\Application\Contracts\SearchEngineInterface;
use App\Database\EntityManager;
use App\Http\Psr7Request;

class InstantSearchEngineTest extends TestCase
{
    public function testSearchNormalizerTurkishCharacters(): void
    {
        $input = 'İstanbul ve Çanakkale Çok Güzeldir! ĞIÖŞÜçğıöşü';
        $normalized = SearchNormalizer::normalize($input);

        $this->assertEquals('istanbul ve canakkale cok guzeldir giosucgiosu', $normalized);

        $tokens = SearchNormalizer::tokenize('Şampiyonluk Yarışı');
        $this->assertContains('sampiyonluk', $tokens);
        $this->assertContains('yarisi', $tokens);
    }

    public function testInstantSearchApiControllerMeilisearchPath(): void
    {
        $driver = $this->createMock(SearchEngineInterface::class);
        $driver->method('isEnabled')->willReturn(true);
        $driver->method('search')->willReturn([
            ['id' => '1', 'title' => 'Test Thread']
        ]);

        $searchManager = new SearchManager($driver);
        $threads = $this->createMock(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class);
        $provider = new \App\Infrastructure\Services\DefaultInstantSearchProvider($searchManager, $threads);

        $controller = new InstantSearchApiController($provider);
        $request = new Psr7Request('GET', route_path('api.v1.get.search.instant') . '?q=Test');

        $response = $controller->search($request);
        $this->assertEquals(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        $this->assertEquals('meilisearch', $body['data']['engine']);
        $this->assertCount(1, $body['data']['results']);
    }
}
