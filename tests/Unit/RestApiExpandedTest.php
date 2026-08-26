<?php

declare(strict_types=1);

namespace Tests\Unit;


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
        $this->user->password_hash = password_hash('secret', PASSWORD_ARGON2ID);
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
        $controller = new CategoryApiController($this->em, $this->translator);

        // Store
        $req = new Psr7Request('POST', '/api/v1/categories', [], json_encode(['name' => 'PHP Development ' . uniqid(), 'description' => 'PHP framework talks']));
        $res = $controller->store($req);
        if ($res->getStatusCode() !== 201) {
            throw new \RuntimeException("Expected 201, got " . $res->getStatusCode());
        }

        // Index
        $reqIndex = new Psr7Request('GET', '/api/v1/categories');
        $resIndex = $controller->index($reqIndex);
        if ($resIndex->getStatusCode() !== 200) {
            throw new \RuntimeException("Expected 200, got " . $resIndex->getStatusCode());
        }

        // Show
        $reqShow = new Psr7Request('GET', '/api/v1/categories/' . $this->cat->id);
        $resShow = $controller->show($reqShow, $this->cat->id);
        if ($resShow->getStatusCode() !== 200) {
            throw new \RuntimeException("Expected 200, got " . $resShow->getStatusCode());
        }
    }

    public function testThreadAndPostCrudApi(): void
    {
        $this->setUp();
        $threadCtrl = new ThreadApiController($this->em);
        $postCtrl = new PostApiController($this->em, $this->translator);

        // Store Thread
        $reqThread = new Psr7Request('POST', '/api/v1/threads', [], json_encode([
            'category_id' => $this->cat->id,
            'user_id' => $this->user->id,
            'title' => 'API Thread Title',
            'content' => 'API Thread Content long enough',
        ]));
        $resThread = $threadCtrl->store($reqThread);
        if ($resThread->getStatusCode() !== 201) {
            throw new \RuntimeException("Expected 201 on thread store, got " . $resThread->getStatusCode());
        }

        $threadData = json_decode((string)$resThread->getBody(), true);
        $threadId = (int)($threadData['data']['data']['id'] ?? $threadData['data']['id'] ?? 1);

        // Store Post
        $reqPost = new Psr7Request('POST', "/api/v1/threads/{$threadId}/posts", [], json_encode([
            'user_id' => $this->user->id,
            'content' => 'First reply to thread',
        ]));
        $resPost = $postCtrl->store($reqPost, $threadId);
        if ($resPost->getStatusCode() !== 201) {
            throw new \RuntimeException("Expected 201 on post store, got " . $resPost->getStatusCode());
        }

        // Lock Thread
        $resLock = $threadCtrl->lock(new Psr7Request('POST', "/api/v1/threads/{$threadId}/lock"), $threadId);
        if ($resLock->getStatusCode() !== 200) {
            throw new \RuntimeException("Expected 200 on lock thread, got " . $resLock->getStatusCode());
        }
    }

    public function testAuthAndNotificationApi(): void
    {
        $this->setUp();
        $authCtrl = new AuthApiController($this->em, $this->translator);
        $notifCtrl = new NotificationApiController($this->em, $this->translator);

        // Me
        $resMe = $authCtrl->me(new Psr7Request('GET', "/api/v1/auth/me?user_id={$this->user->id}"));
        if ($resMe->getStatusCode() !== 200) {
            throw new \RuntimeException("Expected 200 on me endpoint");
        }

        // Notifications index
        $resNotif = $notifCtrl->index(new Psr7Request('GET', "/api/v1/notifications?user_id={$this->user->id}"));
        if ($resNotif->getStatusCode() !== 200) {
            throw new \RuntimeException("Expected 200 on notifications index");
        }
    }
}
