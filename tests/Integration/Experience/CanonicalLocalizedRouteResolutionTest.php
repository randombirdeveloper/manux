<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteRegistrar;
use App\Http\Psr7Request;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class CanonicalLocalizedRouteResolutionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        RouteCatalog::getDefaultInstance()->reset();
        RouteCatalog::getDefaultInstance()->ensureLoaded();
    }

    public function testUserProfileResolvesInAllThreeLanguages(): void
    {
        $enUrl = route('user.profile', ['username' => 'testuser', 'id' => 'testuser'], 'en');
        $trUrl = route('user.profile', ['username' => 'testuser', 'id' => 'testuser'], 'tr');
        $deUrl = route('user.profile', ['username' => 'testuser', 'id' => 'testuser'], 'de');

        $this->assertSame('http://localhost:8080/user/testuser', $enUrl);
        $this->assertSame('http://localhost:8080/kullanici/testuser', $trUrl);
        $this->assertSame('http://localhost:8080/benutzer/testuser', $deUrl);
    }

    public function testCategoryShowResolvesInAllThreeLanguages(): void
    {
        $enUrl = route('categories.show', ['slug' => 'general-discussion', 'id' => '1'], 'en');
        $trUrl = route('categories.show', ['slug' => 'genel-tartisma', 'id' => '1'], 'tr');
        $deUrl = route('categories.show', ['slug' => 'allgemeine-diskussion', 'id' => '1'], 'de');

        $this->assertSame('http://localhost:8080/category/general-discussion', $enUrl);
        $this->assertSame('http://localhost:8080/kategori/genel-tartisma', $trUrl);
        $this->assertSame('http://localhost:8080/kategorie/allgemeine-diskussion', $deUrl);
    }

    public function testRouteRegistrarRegistersCanonicalUserSlugAndLocalizedPaths(): void
    {
        $router = new Router();
        $registrar = new RouteRegistrar($router);
        $registrar->registerWebRoutes();

        $registeredPaths = array_column($router->registeredRoutes(), 'path');

        $this->assertContains('/u/{username}', $registeredPaths);
        $this->assertContains('/user/{id}', $registeredPaths);
        $this->assertContains('/kullanici/{id}', $registeredPaths);
        $this->assertContains('/benutzer/{id}', $registeredPaths);

        $this->assertContains('/category/{slug}', $registeredPaths);
        $this->assertContains('/kategori/{slug}', $registeredPaths);
        $this->assertContains('/kategorie/{slug}', $registeredPaths);
    }
}
