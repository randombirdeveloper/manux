<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\DeleteThreadHandler;
use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\LoginUserHandler;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Cqrs\Commands\RegisterUserHandler;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\CategoryWebController;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Psr7Request;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\Validation\Validator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

class WebRoutingAndControllersTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);
    }

    public function testThreadWebControllerIndexAndShow(): void
    {
        $controller = $this->createThreadController();

        $reqIndex = new Psr7Request('GET', route_path('threads.index'));
        $resIndex = $controller->index($reqIndex);
        $this->assertEquals(200, $resIndex->getStatusCode());
        $this->assertStringContainsString('text/html', $resIndex->getHeaderLine('Content-Type'));

        $reqShow = new Psr7Request('GET', '/threads/1');
        $resShow = $controller->show($reqShow, 999999);
        $this->assertEquals(404, $resShow->getStatusCode());
    }

    public function testThreadWebControllerStoreAndReply(): void
    {
        $controller = $this->createThreadController();
        $this->authenticateAs(1);

        $reqCreate = new Psr7Request('GET', route_path('threads.create'));
        $resCreate = $controller->create($reqCreate);
        $this->assertEquals(200, $resCreate->getStatusCode());

        $reqStore = (new Psr7Request('POST', route_path('threads.store')))
            ->withParsedBody([
                'title' => 'Web Test Thread Title',
                'content' => 'Web Test Thread Content Body',
                'category_id' => 1,
            ]);
        $resStore = $controller->store($reqStore);
        $this->assertEquals(302, $resStore->getStatusCode());
        $this->assertTrue($resStore->hasHeader('Location'));

        $thread = new Thread();
        $thread->title = 'Dummy Thread';
        $thread->content = 'Content';
        $thread->user_id = 1;
        $thread->category_id = 1;
        $this->em->save($thread);
        $threadId = $thread->id ?? 1;

        $reqReply = (new Psr7Request('POST', route_path('posts.store', ['threadId' => $threadId])))
            ->withParsedBody(['content' => 'Web Test Reply Content Body']);
        $resReply = $controller->storeReply($reqReply, $threadId);
        $this->assertEquals(302, $resReply->getStatusCode());
    }

    public function testAuthWebControllerLoginAndRegister(): void
    {
        $controller = $this->createAuthController();

        $level = ob_get_level();
        try {
            $reqShowLogin = new Psr7Request('GET', route_path('login'));
            $resShowLogin = $controller->showLogin($reqShowLogin);
            $this->assertEquals(200, $resShowLogin->getStatusCode());

            $reqShowReg = new Psr7Request('GET', route_path('register'));
            $resShowReg = $controller->showRegister($reqShowReg);
            $this->assertEquals(200, $resShowReg->getStatusCode());

            $uniqueEmail = 'web_test_' . uniqid() . '@example.com';
            $reqRegister = (new Psr7Request('POST', route_path('register.post')))
                ->withParsedBody([
                    'username' => 'webuser_' . uniqid(),
                    'email' => $uniqueEmail,
                    'password' => 'secret123',
                ]);
            $resRegister = $controller->register($reqRegister);
            $this->assertEquals(302, $resRegister->getStatusCode());

            $reqLogin = (new Psr7Request('POST', route_path('login.post')))
                ->withParsedBody([
                    'email' => $uniqueEmail,
                    'password' => 'secret123',
                ]);
            $resLogin = $controller->login($reqLogin);
            $this->assertEquals(302, $resLogin->getStatusCode());

            $reqLogout = new Psr7Request('POST', route_path('logout'));
            $resLogout = $controller->logout($reqLogout);
            $this->assertEquals(302, $resLogout->getStatusCode());
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    public function testCategoryWebControllerShow(): void
    {
        $catRepo = new \App\Infrastructure\Persistence\EntityManagerCategoryRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new CategoryWebController($catRepo, $threadRepo);
        $req = new Psr7Request('GET', '/categories/1');
        $res = $controller->show($req, 1);
        $this->assertContains($res->getStatusCode(), [200, 404]);
    }

    public function testUserWebControllerProfile(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);
        $req = new Psr7Request('GET', '/u/admin-1');
        $res = $controller->profile($req, 'admin', 1);
        $this->assertContains($res->getStatusCode(), [200, 404]);

        $reqPureId = new Psr7Request('GET', '/u/1');
        $resPureId = $controller->profile($reqPureId, '1');
        $this->assertSame(404, $resPureId->getStatusCode());
    }

    private function createThreadController(): ThreadWebController
    {
        $threadRepo = new EntityManagerThreadRepository($this->em);
        return new ThreadWebController($threadRepo, new Translator(), new TemplateEngine(), $this->createCommandBus());
    }

    private function createAuthController(): AuthWebController
    {
        return new AuthWebController(new Translator(), new TemplateEngine(), $this->createCommandBus(), new PhpSessionAuthenticator());
    }

    private function createCommandBus(): CommandBus
    {
        $translator = new Translator();
        $validator = new Validator($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $outboxRepo = new DatabaseOutboxRepository($this->em);
        $outbox = new OutboxDispatcher($outboxRepo);
        $session = new PhpSessionAuthenticator();
        $authorization = new class () implements PrincipalAuthorizationInterface {
            public function allows(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $permission, ?int $tenantId = null): bool
            {
                return true;
            }

            public function hasCapability(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability, ?int $tenantId = null): bool
            {
                return true;
            }

            public function roleHasCapability(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability): bool
            {
                return true;
            }

            public function roleId(int $userId, ?int $tenantId = null): ?int
            {
                return 1;
            }

            public function roleCapabilities(int $roleId): array
            {
                return [];
            }

            public function userCapabilities(int $userId, ?int $tenantId = null): array
            {
                return [];
            }
        };
        $bus = new CommandBus(null, $this->em);
        $bus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, $validator, $outbox, $postRepo));
        $bus->register(CreatePostCommand::class, new CreatePostHandler($postRepo, $validator, $threadRepo));
        $bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($threadRepo, $validator, $authorization, $outbox, $translator));
        $bus->register(DeleteThreadCommand::class, new DeleteThreadHandler($threadRepo, $authorization, $outbox, $translator));
        $bus->register(RegisterUserCommand::class, new RegisterUserHandler($userRepo, $validator, new SettingsSchemaManager(), $session, $outbox, $translator));
        $bus->register(LoginUserCommand::class, new LoginUserHandler($userRepo, $validator, $session));
        $bus->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($threadRepo, $translator));

        return $bus;
    }

    private function authenticateAs(int $userId): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION['user_id'] = $userId;
    }
}
