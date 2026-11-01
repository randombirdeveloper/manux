<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\Services\ThreadSlugService;
use App\Services\ThreadUrlGenerator;
use App\Validation\Validator;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class ThreadCanonicalRoutingTest extends TestCase
{
    private EntityManager $em;
    private CommandBus $bus;
    private ThreadWebController $controller;
    private EntityManagerThreadRepository $threadRepo;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);
        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $outboxRepo = new DatabaseOutboxRepository($this->em);
        $outbox = new OutboxDispatcher($outboxRepo);
        $validator = new Validator($this->em);
        $translator = new Translator();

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

        $this->bus = new CommandBus(null, $this->em);
        $this->bus->register(CreateThreadCommand::class, new CreateThreadHandler($this->threadRepo, $validator, $outbox, $postRepo));
        $this->bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($this->threadRepo, $validator, $authorization, $outbox, $translator));
        $this->bus->register(\App\Cqrs\Commands\RecordThreadViewCommand::class, new \App\Cqrs\Commands\RecordThreadViewHandler($this->threadRepo, $translator));

        $view = new TemplateEngine();

        $this->controller = new ThreadWebController(
            $this->threadRepo,
            $translator,
            $view,
            $this->bus,
            $postRepo,
            null,
            null,
            null,
            null,
            $userRepo,
            authorization: $authorization
        );

        $category = new Category();
        $category->name = 'Genel';
        $category->slug = 'genel';
        $this->em->save($category);

        $user = new User();
        $user->username = 'testuser';
        $user->email = 'test@example.com';
        $user->password_hash = 'secret';
        $this->em->save($user);
    }

    public function testThreadCreationGeneratesDeterministicSlugWithId(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'PHP Kurulum Rehberi',
            'Bu bir kurulum rehberidir.'
        ));

        self::assertInstanceOf(Thread::class, $thread);
        $id = (int)$thread->id;
        self::assertGreaterThan(0, $id);
        self::assertSame("php-kurulum-rehberi-{$id}", $thread->slug);
    }

    public function testCanonicalSlugAccessReturns200(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Canonical Test Konusu',
            'Icerik...'
        ));
        $id = (int)$thread->id;
        $canonicalSlug = $thread->slug;

        $canonicalUrl = ThreadUrlGenerator::url($thread);
        $canonicalPath = (string)parse_url($canonicalUrl, PHP_URL_PATH);

        $request = new Psr7Request('GET', $canonicalPath);
        $response = $this->controller->show($request, $canonicalSlug);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testLegacyIdRedirects301ToCanonicalSlugInSingleStep(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Eski ID Testi',
            'Icerik...'
        ));
        $id = (int)$thread->id;
        $canonicalSlug = $thread->slug;

        $request = new Psr7Request('GET', "/threads/{$id}");
        $response = $this->controller->show($request, (string)$id);

        self::assertSame(301, $response->getStatusCode());
        self::assertTrue($response->hasHeader('Location'));
        $location = $response->getHeaderLine('Location');
        self::assertStringContainsString($canonicalSlug, $location);
    }

    public function testOutdatedTitleSlugRedirects301ToCurrentCanonicalSlug(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Ilk Baslik',
            'Icerik...'
        ));
        $id = (int)$thread->id;

        $this->bus->dispatch(new UpdateThreadCommand(
            $id,
            1,
            1,
            'Guncel Ikinci Baslik',
            'Guncel Icerik',
            null,
            false,
            false
        ));

        $updatedThread = $this->threadRepo->find($id);
        self::assertNotNull($updatedThread);
        $newSlug = $updatedThread->slug;
        self::assertSame("guncel-ikinci-baslik-{$id}", $newSlug);

        $request = new Psr7Request('GET', "/threads/ilk-baslik-{$id}");
        $response = $this->controller->show($request, "ilk-baslik-{$id}");

        self::assertSame(301, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        self::assertStringContainsString($newSlug, $location);
    }

    public function testRedirectPreservesQueryParams(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Parametre Testi',
            'Icerik...'
        ));
        $id = (int)$thread->id;

        $request = (new Psr7Request('GET', "/threads/{$id}?page=2&sort=newest"))
            ->withQueryParams(['page' => '2', 'sort' => 'newest']);

        $response = $this->controller->show($request, (string)$id);

        self::assertSame(301, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        self::assertStringContainsString('page=2', $location);
        self::assertStringContainsString('sort=newest', $location);
    }

    public function testPrivateThreadWithoutPermissionReturns403WithoutRedirecting(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Gizli Ozel Konu',
            'Ozel Icerik',
            null,
            null,
            true
        ));
        $id = (int)$thread->id;

        $request = (new Psr7Request('GET', "/threads/{$id}"))
            ->withAttribute('auth_user_id', 0);

        $response = $this->controller->show($request, (string)$id);

        self::assertSame(403, $response->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
    }

    public function testDeletedThreadReturns404(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Silinen Konu',
            'Icerik...'
        ));
        $id = (int)$thread->id;
        $slug = $thread->slug;

        $thread->deleted_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        $request = new Psr7Request('GET', "/threads/{$slug}");
        $response = $this->controller->show($request, $slug);

        self::assertSame(404, $response->getStatusCode());
    }
}
