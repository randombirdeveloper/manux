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

    public function testCategoryShowWithOnlySlugOrOnlyIdNeverOutputsUnresolvedPlaceholder(): void
    {
        $urlWithSlugOnly = route('categories.show', ['slug' => 'gaming'], 'en');
        $this->assertSame('http://localhost:8080/category/gaming', $urlWithSlugOnly);
        $this->assertStringNotContainsString('{slug}', $urlWithSlugOnly);
        $this->assertStringNotContainsString('%7Bslug%7D', $urlWithSlugOnly);

        $urlWithIdOnly = route('categories.show', ['id' => 9], 'en');
        $this->assertSame('http://localhost:8080/category/9', $urlWithIdOnly);
        $this->assertStringNotContainsString('{slug}', $urlWithIdOnly);
        $this->assertStringNotContainsString('%7Bslug%7D', $urlWithIdOnly);

        $comp = new \App\View\Components\Forum\CategoryListComponent();
        $cat = (object)[
            'id' => 15,
            'name' => 'Tech News',
            'slug' => 'tech-news',
            'description' => 'All about tech',
            'icon' => 'fa-laptop',
            'layout_type' => 'large',
        ];
        $html = $comp->render([], ['categories' => [$cat]]);
        $this->assertStringContainsString('href=\'http://localhost:8080/category/tech-news\'', $html);
        $this->assertStringNotContainsString('{slug}', $html);
        $this->assertStringNotContainsString('%7Bslug%7D', $html);
    }
}
