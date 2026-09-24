<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategorySlugAliasRepository;
use App\Services\CategorySlugService;
use PHPUnit\Framework\TestCase;

class CategorySlugAliasRedirectTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityManagerCategoryRepository $categoryRepo;
    private DatabaseCategorySlugAliasRepository $aliasRepo;
    private CategorySlugService $slugService;
    private CategoryWebController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);
        $this->categoryRepo = new EntityManagerCategoryRepository($this->em);
        $this->aliasRepo = new DatabaseCategorySlugAliasRepository($this->connection->getPdo());
        $this->slugService = new CategorySlugService($this->aliasRepo);
        $this->controller = new CategoryWebController(
            categories: $this->categoryRepo,
            slugAliases: $this->aliasRepo
        );
    }

    public function testSlugifyNormalizesTurkishCharacters(): void
    {
        $raw = 'Örnek Başlık ve Şahane Çözümler (İnceleme)';
        $slug = CategorySlugService::slugify($raw);
        $this->assertSame('ornek-baslik-ve-sahane-cozumler-inceleme', $slug);
    }

    public function testGenerateUniqueSlugAvoidsCollisions(): void
    {
        $cat = new Category();
        $cat->name = 'Teknoloji';
        $cat->slug = 'teknoloji';
        $cat->is_active = true;
        $this->em->save($cat);

        $this->assertTrue($this->aliasRepo->isSlugTaken('teknoloji'));

        $unique = $this->slugService->generateUniqueSlug('Teknoloji', 99);
        $this->assertSame('teknoloji-99', $unique);

        $this->aliasRepo->recordAlias(88, 'teknoloji-99');
        $unique2 = $this->slugService->generateUniqueSlug('Teknoloji', 99);
        $this->assertSame('teknoloji-2', $unique2);
    }

    public function testOldSlugRedirectsToCurrentSlugWith301(): void
    {
        $cat = new Category();
        $cat->name = 'Oyun Dünyası';
        $cat->slug = 'yeni-oyunlar';
        $cat->is_active = true;
        $this->em->save($cat);
        $catId = (int)$cat->id;

        $this->aliasRepo->recordAlias($catId, 'eski-oyunlar');

        $req = new Psr7Request('GET', '/categories/eski-oyunlar');
        $resp = $this->controller->show($req, 'eski-oyunlar');

        $this->assertSame(301, $resp->getStatusCode());
        $this->assertSame('/categories/yeni-oyunlar', $resp->getHeaderLine('Location'));
    }

    public function testQueryParamsPreservedInRedirect(): void
    {
        $cat = new Category();
        $cat->name = 'Haberler';
        $cat->slug = 'guncel-haberler';
        $cat->is_active = true;
        $this->em->save($cat);
        $catId = (int)$cat->id;

        $this->aliasRepo->recordAlias($catId, 'eski-haberler');

        $req = new Psr7Request('GET', '/categories/eski-haberler?page=2&sort=latest', ['page' => '2', 'sort' => 'latest']);
        $resp = $this->controller->show($req, 'eski-haberler');

        $this->assertSame(301, $resp->getStatusCode());
        $this->assertSame('/categories/guncel-haberler?page=2&sort=latest', $resp->getHeaderLine('Location'));
    }

    public function testMultiHopAliasResolvesDirectlyWithoutChain(): void
    {
        $cat = new Category();
        $cat->name = 'Donanım';
        $cat->slug = 'donanim-v3';
        $cat->is_active = true;
        $this->em->save($cat);
        $catId = (int)$cat->id;

        $this->aliasRepo->recordAlias($catId, 'donanim-v1');
        $this->aliasRepo->recordAlias($catId, 'donanim-v2');

        $req1 = new Psr7Request('GET', '/categories/donanim-v1');
        $resp1 = $this->controller->show($req1, 'donanim-v1');
        $this->assertSame(301, $resp1->getStatusCode());
        $this->assertSame('/categories/donanim-v3', $resp1->getHeaderLine('Location'));

        $req2 = new Psr7Request('GET', '/categories/donanim-v2');
        $resp2 = $this->controller->show($req2, 'donanim-v2');
        $this->assertSame(301, $resp2->getStatusCode());
        $this->assertSame('/categories/donanim-v3', $resp2->getHeaderLine('Location'));
    }

    public function testUnknownSlugReturns404(): void
    {
        $req = new Psr7Request('GET', '/categories/non-existent');
        $resp = $this->controller->show($req, 'non-existent');
        $this->assertSame(404, $resp->getStatusCode());
    }
}
