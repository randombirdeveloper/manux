<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;

final class CategoryWebControllerTest extends TestCase
{
    private EntityManager $em;
    private CategoryWebController $controller;
    private FakeAuthorization $auth;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);

        $categoryRepo = new EntityManagerCategoryRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $prefixRepo = new EntityManagerThreadPrefixRepository($this->em);
        $translator = new Translator();
        $view = new TemplateEngine();
        $settings = new SettingsSchemaManager();
        $this->auth = new FakeAuthorization();

        $this->controller = new CategoryWebController(
            categories: $categoryRepo,
            threads: $threadRepo,
            translator: $translator,
            view: $view,
            prefixes: $prefixRepo,
            settings: $settings,
            authorization: $this->auth
        );
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testShowReturns404ForNonexistentCategory(): void
    {
        $request = new Psr7Request('GET', route_path('categories.show', ['slug' => 'nonexistent']));
        $response = $this->controller->show($request, 'nonexistent');

        self::assertSame(404, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
    }

    public function testShowRendersCategoryWithPaginationAndPrefixFilter(): void
    {
        $user = new User();
        $user->username = 'tester';
        $user->email = 'tester@example.com';
        $user->password_hash = password_hash('secret', PASSWORD_BCRYPT);
        $this->em->save($user);

        $category = new Category();
        $category->name = 'General Discussion';
        $category->slug = 'general-discussion';
        $category->description = 'Category for testing';
        $category->image = '/uploads/categories/naruto-thumbnail.webp';
        $category->banner_image = '/uploads/categories/naruto-banner.webp';
        $this->em->save($category);
        $categoryId = (int)$category->id;

        $prefix = new ThreadPrefix();
        $prefix->name = 'Guide';
        $prefix->text_color = '#10b981';
        $prefix->bg_color = 'rgba(16,185,129,0.15)';
        $this->em->save($prefix);
        $prefixId = (int)$prefix->id;

        for ($i = 1; $i <= 25; $i++) {
            $thread = new Thread();
            $thread->title = "Test Thread {$i}";
            $thread->slug = "test-thread-{$i}";
            $thread->content = "Content for thread {$i}";
            $thread->category_id = $categoryId;
            $thread->user_id = (int)$user->id;
            if ($i <= 5) {
                $thread->prefix_id = $prefixId;
            }
            $this->em->save($thread);
        }

        $requestPage1 = new Psr7Request('GET', route_path('categories.show', ['slug' => 'general-discussion']) . '?page=1');
        $responsePage1 = $this->controller->show($requestPage1, 'general-discussion');

        self::assertSame(200, $responsePage1->getStatusCode());
        $htmlPage1 = (string)$responsePage1->getBody();
        self::assertStringContainsString('General Discussion', $htmlPage1);
        self::assertStringContainsString('category-header-card--with-banner', $htmlPage1);
        self::assertStringContainsString('/uploads/categories/naruto-banner.webp', $htmlPage1);
        self::assertStringContainsString('/uploads/categories/naruto-thumbnail.webp', $htmlPage1);
        self::assertStringContainsString('page=2', $htmlPage1);

        $requestPage2 = new Psr7Request('GET', route_path('categories.show', ['slug' => 'general-discussion']) . '?page=2');
        $responsePage2 = $this->controller->show($requestPage2, 'general-discussion');

        self::assertSame(200, $responsePage2->getStatusCode());
        $htmlPage2 = (string)$responsePage2->getBody();
        self::assertStringContainsString('page=1', $htmlPage2);

        $requestPrefix = new Psr7Request('GET', route_path('categories.show', ['slug' => 'general-discussion']) . '?prefix={$prefixId}');
        $responsePrefix = $this->controller->show($requestPrefix, 'general-discussion');

        self::assertSame(200, $responsePrefix->getStatusCode());
        $htmlPrefix = (string)$responsePrefix->getBody();
        self::assertStringContainsString('Guide', $htmlPrefix);
    }

    public function testShowInactiveCategoryReturns403ForGuest(): void
    {
        $category = new Category();
        $category->name = 'Archived Section';
        $category->slug = 'archived-section';
        $category->is_active = false;
        $this->em->save($category);

        $request = new Psr7Request('GET', route_path('categories.show', ['slug' => 'archived-section']));
        $response = $this->controller->show($request, 'archived-section');

        self::assertSame(403, $response->getStatusCode());
    }

    public function testShowInactiveCategoryReturns403ForNonManager(): void
    {
        $category = new Category();
        $category->name = 'Hidden Archive';
        $category->slug = 'hidden-archive';
        $category->is_active = false;
        $this->em->save($category);

        $_SESSION['user_id'] = 45;
        $this->auth->deny(45, 'category.manage');

        $request = new Psr7Request('GET', route_path('categories.show', ['slug' => 'hidden-archive']));
        $response = $this->controller->show($request, 'hidden-archive');

        self::assertSame(403, $response->getStatusCode());
    }

    public function testShowInactiveCategoryReturns200ForManager(): void
    {
        $category = new Category();
        $category->name = 'Staff Archive';
        $category->slug = 'staff-archive';
        $category->is_active = false;
        $this->em->save($category);

        $_SESSION['user_id'] = 88;
        $this->auth->allow(88, 'category.manage');

        $request = new Psr7Request('GET', route_path('categories.show', ['slug' => 'staff-archive']));
        $response = $this->controller->show($request, 'staff-archive');

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Staff Archive', (string)$response->getBody());
    }
}
