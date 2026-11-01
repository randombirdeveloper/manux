<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\Services\ThreadListEnricher;
use App\Validation\Validator;
use App\View\Components\Forum\PostListComponent;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class ThreadSolutionSingleSourceTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerPostRepository $postRepo;
    private EntityManagerThreadRepository $threadRepo;
    private CommandBus $bus;
    private ThreadWebController $controller;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);
        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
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
        $this->bus->register(CreateThreadCommand::class, new CreateThreadHandler($this->threadRepo, $validator, $outbox, $this->postRepo));
        $this->bus->register(CreatePostCommand::class, new CreatePostHandler($this->postRepo, $validator, $this->threadRepo));

        $view = new TemplateEngine();

        $this->controller = new ThreadWebController(
            $this->threadRepo,
            $translator,
            $view,
            $this->bus,
            $this->postRepo,
            null,
            null,
            null,
            null,
            $userRepo,
            authorization: $authorization
        );

        $category = new Category();
        $category->name = 'Yazılım';
        $category->slug = 'yazilim';
        $this->em->save($category);

        $user = new User();
        $user->username = 'cozumyazari';
        $user->email = 'cozum@example.com';
        $user->password_hash = 'secret';
        $this->em->save($user);
    }

    public function testSolvedStatusDerivedStrictlyFromUndeletedSolutionPost(): void
    {
        $thread = $this->bus->dispatch(new CreateThreadCommand(
            1,
            1,
            'Cozum Belirleme Testi',
            'Soru icerigi...'
        ));
        $threadId = (int)$thread->id;

        self::assertSame([], $this->postRepo->getSolvedThreadIds([$threadId]));

        $post = new Post([
            'thread_id' => $threadId,
            'user_id' => 1,
            'content' => 'Bu cozum degil',
            'is_solution' => false,
        ]);
        $this->em->save($post);
        self::assertSame([], $this->postRepo->getSolvedThreadIds([$threadId]));

        $post->is_solution = true;
        $this->em->save($post);
        self::assertSame([$threadId], $this->postRepo->getSolvedThreadIds([$threadId]));

        $post->deleted_at = date('Y-m-d H:i:s');
        $this->em->save($post);
        self::assertSame([], $this->postRepo->getSolvedThreadIds([$threadId]));

        $post->deleted_at = null;
        $this->em->save($post);
        self::assertSame([$threadId], $this->postRepo->getSolvedThreadIds([$threadId]));
    }

    public function testThreadListEnricherPopulatesIsSolvedInBatch(): void
    {
        $thread1 = $this->bus->dispatch(new CreateThreadCommand(1, 1, 'Konu 1', 'Icerik'));
        $thread2 = $this->bus->dispatch(new CreateThreadCommand(1, 1, 'Konu 2', 'Icerik'));

        $solPost = new Post([
            'thread_id' => (int)$thread2->id,
            'user_id' => 1,
            'content' => 'Cozum postu',
            'is_solution' => true,
        ]);
        $this->em->save($solPost);

        $items = [
            (object)['id' => (int)$thread1->id, 'title' => 'Konu 1', 'user_id' => 1, 'category_id' => 1, 'views' => 0, 'created_at' => date('Y-m-d H:i:s'), 'is_locked' => false, 'is_pinned' => false],
            (object)['id' => (int)$thread2->id, 'title' => 'Konu 2', 'user_id' => 1, 'category_id' => 1, 'views' => 0, 'created_at' => date('Y-m-d H:i:s'), 'is_locked' => false, 'is_pinned' => false],
        ];

        $enriched = ThreadListEnricher::enrich(
            $items,
            new Translator(),
            null,
            null,
            $this->postRepo
        );

        self::assertCount(2, $enriched);
        self::assertFalse($enriched[0]->isSolved);
        self::assertTrue($enriched[1]->isSolved);
    }

    public function testIndexFilteredByStatusSolvedDoesNotFailOnNonExistentColumn(): void
    {
        $thread1 = $this->bus->dispatch(new CreateThreadCommand(1, 1, 'Cozulmemis Konu', 'Icerik'));
        $thread2 = $this->bus->dispatch(new CreateThreadCommand(1, 1, 'Cozulmus Konu', 'Icerik'));

        $solPost = new Post([
            'thread_id' => (int)$thread2->id,
            'user_id' => 1,
            'content' => 'Dogru yanit budur.',
            'is_solution' => true,
        ]);
        $this->em->save($solPost);

        $request = (new Psr7Request('GET', route_path('threads.index') . '?status=solved'))
            ->withQueryParams(['status' => 'solved']);

        $response = $this->controller->index($request);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testSolutionCardDoesNotEscapeHtmlTagsIntoVisibleText(): void
    {
        $component = new PostListComponent();

        $solutionPost = (object)[
            'id' => 42,
            'thread_id' => 1,
            'author_name' => 'Uzman',
            'content' => '<p>Bu bir <strong>cozum</strong> metnidir.</p>',
            'created_at' => '2026-09-14 12:00:00',
            'is_solution' => true,
        ];

        $html = $component->render([], [
            'posts' => [(object)['id' => 1, 'user_id' => 1, 'content' => 'First post', 'created_at' => '2026-09-14']],
            'solutionPost' => $solutionPost,
            'solutionJumpUrl' => (function_exists('route') ? route('threads.show', ['slug' => 'test-1', 'id' => '1']) : '/threads/test-1') . '#post-42',
            'thread' => (object)['id' => 1, 'title' => 'Test', 'slug' => 'test-1'],
        ]);

        self::assertStringNotContainsString('&lt;p&gt;', $html);
        self::assertStringNotContainsString('&lt;span&gt;', $html);
        self::assertStringNotContainsString('<p>Bu bir', $html);
        self::assertStringContainsString('Bu bir cozum metnidir.', $html);
        self::assertStringContainsString('Uzman', $html);
    }
}
