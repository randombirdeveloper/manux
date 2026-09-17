<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use Tests\Fixtures\PrincipalAuthorizationFake;

class RestApiExpandedTest extends TestCase
{
    private EntityManager $em;
    private Translator $translator;

    private User $user;
    private Category $cat;

    private ?string $dbPath = null;
    private ?Connection $conn = null;

    public function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/test_rest_api_' . bin2hex(random_bytes(6)) . '.sqlite';

        $this->conn = new Connection([
            'driver' => 'sqlite',
            'database' => $this->dbPath,
        ]);
        $this->em = new EntityManager($this->conn);
        \App\Core\Container::getInstance()->instance(Connection::class, $this->conn);
        \App\Core\Container::getInstance()->instance(EntityManager::class, $this->em);
        \App\Core\Container::getInstance()->instance(\App\Application\Contracts\EntityStoreInterface::class, $this->em);
        \App\Core\Container::getInstance()->instance(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class, new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em));
        \App\Core\Container::getInstance()->instance(\App\Modules\Forum\Domain\Repository\PostRepositoryInterface::class, new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em));
        \App\Core\Container::getInstance()->instance(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class, new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->em));
        \App\Core\Container::getInstance()->instance(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class, new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em));
        $this->translator = new Translator();

        $runner = new MigrationRunner($this->conn);
        $runner->runUp();

        $this->user = new User();
        $this->user->username = 'apiuser_' . uniqid();
        $this->user->email = 'api_' . uniqid() . '@forum.local';
        $this->user->password_hash = password_hash('test-secret-key-value-with-32-bytes', PASSWORD_ARGON2ID);
        $this->em->persist($this->user);
        $this->em->flush();

        $this->cat = new Category();
        $this->cat->name = 'General Tech ' . uniqid();
        $this->cat->slug = 'general-tech-' . uniqid();
        $this->em->persist($this->cat);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->conn = null;
        gc_collect_cycles();
        if ($this->dbPath !== null && is_file($this->dbPath)) {
            @unlink($this->dbPath);
        }
        parent::tearDown();
    }

    public function testCategoryCrudApi(): void
    {
        $authorization = new PrincipalAuthorizationFake(
            [(int)$this->user->id => 1],
            [(int)$this->user->id => ['category.create']]
        );
        $controller = new CategoryApiController(new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->em), $this->translator, $authorization);

        
        $req = (new Psr7Request('POST', route_path('api.v1.post.categories'), [], json_encode(['name' => 'PHP Development ' . uniqid(), 'description' => 'PHP framework talks'])))
            ->withAttribute('auth_user_id', (int)$this->user->id)
            ->withAttribute('granted_permission', 'category.create');
        $res = $controller->store($req);
        self::assertSame(201, $res->getStatusCode());

        
        $reqIndex = new Psr7Request('GET', route_path('api.v1.post.categories'));
        $resIndex = $controller->index($reqIndex);
        self::assertSame(200, $resIndex->getStatusCode());

        
        $reqShow = new Psr7Request('GET', route_path('api.v1.get.categories.id', ['id' => $this->cat->id]));
        $resShow = $controller->show($reqShow, $this->cat->id);
        self::assertSame(200, $resShow->getStatusCode());
    }

    public function testThreadAndPostCrudApi(): void
    {
        $authorization = new PrincipalAuthorizationFake(
            [(int)$this->user->id => 1],
            [(int)$this->user->id => ['thread.lock', 'thread.create', 'post.create']]
        );
        $threadCtrl = new ThreadApiController(new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em), null, null, $authorization);
        $postCtrl = new PostApiController(new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em), $this->translator, $authorization);

        
        $reqThread = (new Psr7Request('POST', route_path('api.v1.post.threads'), [], json_encode([
            'category_id' => $this->cat->id,
            'user_id' => $this->user->id,
            'title' => 'API Thread Title',
            'content' => 'API Thread Content long enough',
        ])))->withAttribute('auth_user_id', (int)$this->user->id);
        $resThread = $threadCtrl->store($reqThread);
        self::assertSame(201, $resThread->getStatusCode());

        $threadData = json_decode((string)$resThread->getBody(), true);
        $threadId = (int)($threadData['data']['data']['id'] ?? $threadData['data']['id'] ?? 1);

        
        $reqPost = (new Psr7Request('POST', route_path('api.v1.get.threads.thread_id.posts', ['threadId' => $threadId]), [], json_encode([
            'user_id' => $this->user->id,
            'content' => 'First reply to thread',
        ])))->withAttribute('auth_user_id', (int)$this->user->id);
        $resPost = $postCtrl->store($reqPost, $threadId);
        self::assertSame(201, $resPost->getStatusCode());

        
        $resLock = $threadCtrl->lock((new Psr7Request('POST', route_path('api.v1.post.threads.id.lock', ['id' => $threadId])))->withAttribute('auth_user_id', (int)$this->user->id), $threadId);
        self::assertSame(200, $resLock->getStatusCode());
    }

    public function testAuthAndNotificationApi(): void
    {
        $authCtrl = new AuthApiController(new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em), $this->translator);
        $notifCtrl = new NotificationApiController(new \App\Infrastructure\Persistence\EntityManagerNotificationRepository($this->em), $this->translator);

        
        $resMe = $authCtrl->me((new Psr7Request('GET', route_path('api.v1.get.auth.me')))->withAttribute('auth_user_id', (int)$this->user->id));
        self::assertSame(200, $resMe->getStatusCode());

        
        $resNotif = $notifCtrl->index((new Psr7Request('GET', route_path('api.v1.get.notifications')))->withAttribute('auth_user_id', (int)$this->user->id));
        self::assertSame(200, $resNotif->getStatusCode());
    }
}
