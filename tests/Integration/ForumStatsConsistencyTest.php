<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Modules\Forum\Application\Query\GetForumStatsQueryHandler;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class ForumStatsConsistencyTest extends TestCase
{
    private Container $container;
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);

        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);
        $this->container->singleton(EntityManager::class, fn () => $this->em);
        $this->container->singleton(Connection::class, fn () => $this->connection);

        $translator = new Translator('en', __DIR__ . '/../../lang');
        $this->container->singleton(Translator::class, fn () => $translator);
    }

    public function testGetGlobalStatsReturnsExpectedKeysAndTypes(): void
    {
        $stats = ForumStatsComponent::getGlobalStats();

        self::assertIsArray($stats);
        self::assertArrayHasKey('threads_count', $stats);
        self::assertArrayHasKey('posts_count', $stats);
        self::assertArrayHasKey('members_count', $stats);
        self::assertArrayHasKey('latest_member', $stats);

        self::assertIsInt($stats['threads_count']);
        self::assertIsInt($stats['posts_count']);
        self::assertIsInt($stats['members_count']);
        self::assertIsString($stats['latest_member']);
        self::assertGreaterThanOrEqual(0, $stats['threads_count']);
        self::assertGreaterThanOrEqual(0, $stats['posts_count']);
        self::assertGreaterThanOrEqual(0, $stats['members_count']);
    }

    public function testGetGlobalStatsUsesRepositoryCounts(): void
    {
        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->expects(self::once())->method('count')->with([])->willReturn(42);

        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $postRepo->expects(self::once())->method('count')->with([])->willReturn(150);

        $userRepo = $this->createMock(UserRepositoryInterface::class);
        $latestUser = new User();
        $latestUser->username = 'Alice';
        $userRepo->expects(self::once())->method('count')->with([])->willReturn(15);
        $userRepo->expects(self::once())->method('findBy')->with([], ['id' => 'DESC'], 1)->willReturn([$latestUser]);

        $this->container->singleton(GetForumStatsQueryHandler::class, fn () => new GetForumStatsQueryHandler(
            $threadRepo,
            $postRepo,
            $userRepo
        ));

        $stats = ForumStatsComponent::getGlobalStats();

        self::assertSame(42, $stats['threads']);
        self::assertSame(150, $stats['posts']);
        self::assertSame(15, $stats['members']);
        self::assertSame('Alice', $stats['latest_member']);
        self::assertSame(42, $stats['threads_count']);
        self::assertSame(150, $stats['posts_count']);
        self::assertSame(15, $stats['members_count']);
    }

    public function testComponentRenderProducesHtmlWithStats(): void
    {
        $component = new ForumStatsComponent();

        $html = $component->render([], [
            'stats' => [
                'threads' => 42,
                'posts' => 150,
                'members' => 15,
            ],
            'latest_member' => (object)['username' => 'Alice'],
        ]);

        self::assertStringContainsString('42', $html);
        self::assertStringContainsString('150', $html);
        self::assertStringContainsString('15', $html);
        self::assertStringContainsString('Alice', $html);
        self::assertStringContainsString('site-statistics-section', $html);
    }

    public function testForumStatisticsPartialFallsBackGracefully(): void
    {
        $partialPath = dirname(__DIR__, 2) . '/themes/default/partials/forum-statistics.twig';
        self::assertFileExists($partialPath);

        $stats = null;
        ob_start();
        \App\Core\FileLoader::include($partialPath, ['stats' => $stats]);
        $rendered = (string)ob_get_clean();

        self::assertNotEmpty($rendered);
        self::assertStringContainsString('site-statistics-section', $rendered);
        self::assertStringContainsString('statistics-grid', $rendered);
    }

    public function testUserProfileControllerDoesNotSupplyForumStats(): void
    {
        $mockUserRepo = $this->createMock(UserRepositoryInterface::class);
        $mockThreadRepo = $this->createMock(ThreadRepositoryInterface::class);

        $user = new User();
        $user->id = 77;
        $user->username = 'tester77';
        $user->email = 'tester77@example.com';

        $mockUserRepo->method('find')->with(77)->willReturn($user);
        $mockUserRepo->method('findByUsername')->willReturn($user);
        $mockThreadRepo->method('findByUser')->willReturn([]);

        $view = $this->createMock(TemplateEngine::class);
        $view->expects(self::once())
            ->method('render')
            ->with(
                'user/profile',
                self::callback(function (array $data): bool {
                    return !isset($data['forumStats']);
                }),
                'layouts/main'
            )
            ->willReturn('<html>profile rendered</html>');

        $controller = new UserWebController(
            users: $mockUserRepo,
            threads: $mockThreadRepo,
            translator: $this->container->get(Translator::class),
            view: $view
        );

        $request = new Psr7Request('GET', '/u/tester77-77');
        $response = $controller->profile($request, 'tester77', 77);

        self::assertSame(200, $response->getStatusCode());
    }
}
