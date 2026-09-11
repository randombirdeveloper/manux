<?php

declare(strict_types=1);

namespace Tests\Integration\Forum;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Repositories\ReadPositionRepositoryInterface;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerReadPositionRepository;
use PHPUnit\Framework\TestCase;

final class ReadPositionTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private ReadPositionRepositoryInterface $repository;

    protected function setUp(): void
    {
        $this->connection = function_exists('app') ? app(Connection::class) : new Connection();
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = function_exists('app') ? app(EntityManager::class) : new EntityManager($this->connection);
        $this->repository = function_exists('app') && app()->has(ReadPositionRepositoryInterface::class)
            ? app(ReadPositionRepositoryInterface::class)
            : new EntityManagerReadPositionRepository($this->em);

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testGetReadPositionReturnsNullWhenNoPositionSaved(): void
    {
        $position = $this->repository->getReadPosition(999, 888, 'default');
        $this->assertNull($position);
    }

    public function testSetAndGetReadPositionPersistsSuccessfully(): void
    {
        $userId = 101;
        $threadId = 202;
        $postId = 303;
        $tenantId = 'default';

        $this->repository->setReadPosition($userId, $threadId, $postId, $tenantId);
        $saved = $this->repository->getReadPosition($userId, $threadId, $tenantId);

        $this->assertSame($postId, $saved);
    }

    public function testReadPositionDoesNotRegressBackwards(): void
    {
        $userId = 101;
        $threadId = 202;
        $tenantId = 'default';

        $this->repository->setReadPosition($userId, $threadId, 50, $tenantId);
        $this->assertSame(50, $this->repository->getReadPosition($userId, $threadId, $tenantId));

        $this->repository->setReadPosition($userId, $threadId, 25, $tenantId);
        $this->assertSame(50, $this->repository->getReadPosition($userId, $threadId, $tenantId));

        $this->repository->setReadPosition($userId, $threadId, 75, $tenantId);
        $this->assertSame(75, $this->repository->getReadPosition($userId, $threadId, $tenantId));
    }

    public function testReadPositionTenantIsolation(): void
    {
        $userId = 101;
        $threadId = 202;

        $this->repository->setReadPosition($userId, $threadId, 42, 'tenant_alpha');
        $this->repository->setReadPosition($userId, $threadId, 99, 'tenant_beta');

        $this->assertSame(42, $this->repository->getReadPosition($userId, $threadId, 'tenant_alpha'));
        $this->assertSame(99, $this->repository->getReadPosition($userId, $threadId, 'tenant_beta'));
        $this->assertNull($this->repository->getReadPosition($userId, $threadId, 'default'));
    }

    public function testThreadWebControllerShowUpdatesReadPositionForAuthenticatedUser(): void
    {
        $now = date('Y-m-d H:i:s');
        $user = new User();
        $user->username = 'read_tester_' . bin2hex(random_bytes(4));
        $user->email = 'read_tester_' . bin2hex(random_bytes(4)) . '@example.com';
        $user->password_hash = 'hash';
        $user->created_at = $now;
        $user->updated_at = $now;
        $this->em->save($user);

        $category = new Category();
        $category->name = 'Read Cat ' . bin2hex(random_bytes(3));
        $category->slug = 'read-cat-' . bin2hex(random_bytes(3));
        $category->icon_type = 'font';
        $category->layout_type = 'standard';
        $category->access_type = 'public';
        $category->order_position = 1;
        $category->is_active = true;
        $category->created_at = $now;
        $category->updated_at = $now;
        $this->em->save($category);

        $thread = new Thread();
        $thread->user_id = (int)$user->id;
        $thread->category_id = (int)$category->id;
        $thread->title = 'Read Test Thread';
        $thread->slug = 'read-test-thread-' . bin2hex(random_bytes(3));
        $thread->created_at = $now;
        $thread->updated_at = $now;
        $this->em->save($thread);

        $post1 = new Post();
        $post1->thread_id = (int)$thread->id;
        $post1->user_id = (int)$user->id;
        $post1->content = 'First post';
        $post1->created_at = $now;
        $this->em->save($post1);

        $post2 = new Post();
        $post2->thread_id = (int)$thread->id;
        $post2->user_id = (int)$user->id;
        $post2->content = 'Second post';
        $post2->created_at = $now;
        $this->em->save($post2);

        $_SESSION['user_id'] = (int)$user->id;

        $controller = app(ThreadWebController::class);
        $request = new Psr7Request('GET', '/threads/' . (int)$thread->id);
        $response = $controller->show($request, (int)$thread->id);

        $this->assertSame(200, $response->getStatusCode());

        $savedPos = $this->repository->getReadPosition((int)$user->id, (int)$thread->id, 'default');
        $this->assertNotNull($savedPos);
        $this->assertGreaterThanOrEqual((int)$post2->id, $savedPos);
    }
}
