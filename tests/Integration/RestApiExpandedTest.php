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

    public function setUp(): void
    {
        $dbPath = __DIR__ . '/../../storage/test_rest_api.sqlite';
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => $dbPath,
        ]);
        $this->em = new EntityManager($conn);
        \App\Core\Container::getInstance()->instance(Connection::class, $conn);
        \App\Core\Container::getInstance()->instance(EntityManager::class, $this->em);
        $this->translator = new Translator();

        $runner = new MigrationRunner($conn);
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

    public function testCategoryCrudApi(): void
    {
        $this->setUp();
        $authorization = new PrincipalAuthorizationFake(
            [(int)$this->user->id => 1],
            [(int)$this->user->id => ['category.create']]
        );
        $controller = new CategoryApiController($this->em, $this->translator, $authorization);

        
        $req = (new Psr7Request('POST', '/api/v1/categories', [], json_encode(['name' => 'PHP Development ' . uniqid(), 'description' => 'PHP framework talks'])))
            ->withAttribute('auth_user_id', (int)$this->user->id)
            ->withAttribute('granted_permission', 'category.create');
        $res = $controller->store($req);
        self::assertSame(201, $res->getStatusCode());

        
        $reqIndex = new Psr7Request('GET', '/api/v1/categories');
        $resIndex = $controller->index($reqIndex);
        self::assertSame(200, $resIndex->getStatusCode());

        
        $reqShow = new Psr7Request('GET', '/api/v1/categories/' . $this->cat->id);
        $resShow = $controller->show($reqShow, $this->cat->id);
        self::assertSame(200, $resShow->getStatusCode());
    }

    public function testThreadAndPostCrudApi(): void
    {
        $this->setUp();
        $authorization = new PrincipalAuthorizationFake(
            [(int)$this->user->id => 1],
            [(int)$this->user->id => ['thread.lock']]
        );
        $threadCtrl = new ThreadApiController($this->em, null, null, $authorization);
        $postCtrl = new PostApiController($this->em, $this->translator, $authorization);

        
        $reqThread = (new Psr7Request('POST', '/api/v1/threads', [], json_encode([
            'category_id' => $this->cat->id,
            'user_id' => $this->user->id,
            'title' => 'API Thread Title',
            'content' => 'API Thread Content long enough',
        ])))->withAttribute('auth_user_id', (int)$this->user->id);
        $resThread = $threadCtrl->store($reqThread);
        self::assertSame(201, $resThread->getStatusCode());

        $threadData = json_decode((string)$resThread->getBody(), true);
        $threadId = (int)($threadData['data']['data']['id'] ?? $threadData['data']['id'] ?? 1);

        
        $reqPost = (new Psr7Request('POST', "/api/v1/threads/{$threadId}/posts", [], json_encode([
            'user_id' => $this->user->id,
            'content' => 'First reply to thread',
        ])))->withAttribute('auth_user_id', (int)$this->user->id);
        $resPost = $postCtrl->store($reqPost, $threadId);
        self::assertSame(201, $resPost->getStatusCode());

        
        $resLock = $threadCtrl->lock((new Psr7Request('POST', "/api/v1/threads/{$threadId}/lock"))->withAttribute('auth_user_id', (int)$this->user->id), $threadId);
        self::assertSame(200, $resLock->getStatusCode());
    }

    public function testAuthAndNotificationApi(): void
    {
        $this->setUp();
        $authCtrl = new AuthApiController($this->em, $this->translator);
        $notifCtrl = new NotificationApiController($this->em, $this->translator);

        
        $resMe = $authCtrl->me((new Psr7Request('GET', '/api/v1/auth/me'))->withAttribute('auth_user_id', (int)$this->user->id));
        self::assertSame(200, $resMe->getStatusCode());

        
        $resNotif = $notifCtrl->index((new Psr7Request('GET', '/api/v1/notifications'))->withAttribute('auth_user_id', (int)$this->user->id));
        self::assertSame(200, $resNotif->getStatusCode());
    }
}
