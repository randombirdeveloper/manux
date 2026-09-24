<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Auth\RbacEngine;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class CategoryApiHierarchyUpdateTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private CategoryApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('categories', ['id' => 1, 'name' => 'Main Category', 'slug' => 'main-cat', 'parent_id' => null, 'order_position' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('categories', ['id' => 2, 'name' => 'Child Category', 'slug' => 'child-cat', 'parent_id' => null, 'order_position' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $categoryRepo = new EntityManagerCategoryRepository($this->em);
        $rbac = new RbacEngine();
        $auth = new EntityManagerPrincipalAuthorization($this->em, $rbac);
        $translator = new Translator();

        $this->controller = new CategoryApiController(
            categories: $categoryRepo,
            authorization: $auth,
            translator: $translator
        );
    }

    public function testCategoryUpdateSupportsParentIdAndOrderPosition(): void
    {
        $payload = json_encode([
            'name' => 'Subcategory Renamed',
            'parent_id' => 1,
            'order_position' => 5,
        ]);

        $request = (new Psr7Request('PUT', '/api/v1/categories/2', ['Content-Type' => 'application/json'], $payload))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('granted_permission', 'category.edit');

        $response = $this->controller->update($request, 2);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('Subcategory Renamed', $body['data']['data']['name']);
        self::assertSame(1, $body['data']['data']['parent_id']);
        self::assertSame(5, $body['data']['data']['order_position']);

        $updated = $this->em->find(Category::class, 2);
        self::assertInstanceOf(Category::class, $updated);
        self::assertSame('Subcategory Renamed', $updated->name);
        self::assertSame(1, $updated->parent_id);
        self::assertSame(5, $updated->order_position);
    }

    public function testCategoryCannotBeParentOfItself(): void
    {
        $payload = json_encode([
            'parent_id' => 2,
        ]);

        $request = (new Psr7Request('PUT', '/api/v1/categories/2', ['Content-Type' => 'application/json'], $payload))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('granted_permission', 'category.edit');

        $response = $this->controller->update($request, 2);
        self::assertSame(200, $response->getStatusCode());

        $updated = $this->em->find(Category::class, 2);
        self::assertInstanceOf(Category::class, $updated);
        self::assertNull($updated->parent_id);
    }
}
