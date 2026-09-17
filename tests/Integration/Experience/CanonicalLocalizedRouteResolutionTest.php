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
        $enUrl = route('user.profile', ['username' => 'testuser', 'id' => '1'], 'en');
        $trUrl = route('user.profile', ['username' => 'testuser', 'id' => '1'], 'tr');
        $deUrl = route('user.profile', ['username' => 'testuser', 'id' => '1'], 'de');

        $this->assertSame('http://localhost:8080/user/testuser-1', $enUrl);
        $this->assertSame('http://localhost:8080/kullanici/testuser-1', $trUrl);
        $this->assertSame('http://localhost:8080/benutzer/testuser-1', $deUrl);
        $this->assertSame($enUrl, route('user.profile', ['username' => 'testuser', 'id' => '1']));
    }

    public function testCategoryShowResolvesInAllThreeLanguages(): void
    {
        $enUrl = route('categories.show', ['slug' => 'general-discussion', 'id' => '1'], 'en');
        $trUrl = route('categories.show', ['slug' => 'genel-tartisma', 'id' => '1'], 'tr');
        $deUrl = route('categories.show', ['slug' => 'allgemeine-diskussion', 'id' => '1'], 'de');

        $this->assertSame(route('categories.show', ['slug' => 'general-discussion']), $enUrl);
        $this->assertSame(route('categories.show', ['slug' => 'genel-tartisma'], 'tr'), $trUrl);
        $this->assertSame(route('categories.show', ['slug' => 'allgemeine-diskussion'], 'de'), $deUrl);
    }

    public function testRouteRegistrarRegistersCanonicalUserSlugAndLocalizedPaths(): void
    {
        $router = new Router();
        $registrar = new RouteRegistrar($router);
        $registrar->registerWebRoutes();

        $registeredPaths = array_column($router->registeredRoutes(), 'path');

        $this->assertContains('/u/{username}-{id}', $registeredPaths);
        $this->assertContains(rawurldecode(route_path('user.profile', ['username' => '{username}', 'id' => '{id}'])), $registeredPaths);
        $this->assertContains(rawurldecode(route_path('user.profile', ['username' => '{username}', 'id' => '{id}'], 'tr')), $registeredPaths);
        $this->assertContains(rawurldecode(route_path('user.profile', ['username' => '{username}', 'id' => '{id}'], 'de')), $registeredPaths);

        $this->assertContains(rawurldecode(route_path('categories.show', ['slug' => '{slug}'])), $registeredPaths);
        $this->assertContains(rawurldecode(route_path('categories.show', ['slug' => '{slug}'], 'tr')), $registeredPaths);
        $this->assertContains(rawurldecode(route_path('categories.show', ['slug' => '{slug}'], 'de')), $registeredPaths);
    }

    public function testCategoryShowWithOnlySlugOrOnlyIdNeverOutputsUnresolvedPlaceholder(): void
    {
        $urlWithSlugOnly = route('categories.show', ['slug' => 'gaming'], 'en');
        $this->assertSame(route('categories.show', ['slug' => 'gaming']), $urlWithSlugOnly);
        $this->assertStringNotContainsString('{slug}', $urlWithSlugOnly);
        $this->assertStringNotContainsString('%7Bslug%7D', $urlWithSlugOnly);

        $urlWithIdOnly = route('categories.show', ['id' => 9], 'en');
        $this->assertSame(route('categories.show', ['slug' => 9]), $urlWithIdOnly);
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
