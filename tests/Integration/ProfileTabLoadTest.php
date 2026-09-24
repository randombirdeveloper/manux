<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Routing\RouteCatalog;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;

final class ProfileTabLoadTest extends TestCase
{
    private EntityManager $em;
    private User $user;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $this->em = new EntityManager($connection);

        $user = new User();
        $user->username = 'tab_tester';
        $user->email = 'tester@example.com';
        $user->password_hash = password_hash('secret', PASSWORD_BCRYPT);
        $this->em->save($user);

        $this->user = $user;

        RouteCatalog::getDefaultInstance()->reset();
        RouteCatalog::getDefaultInstance()->ensureLoaded();
    }

    public function testDefaultTabRendersThreadsSSRAndOtherTabsAsSkeleton(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = new Psr7Request('GET', '/u/tab_tester-' . $this->user->id);
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringContainsString('id="tab-threads" data-tab="threads" data-loaded="1"', $body);
        self::assertStringContainsString('id="tab-posts" data-tab="posts" data-loaded="0"', $body);
        self::assertStringContainsString('profile-tab-skeleton', $body);
    }

    public function testSpecificTabRendersRequestedTabSSR(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = (new Psr7Request('GET', '/u/tab_tester-' . $this->user->id . '?tab=posts'))
            ->withQueryParams(['tab' => 'posts']);
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringContainsString('id="tab-posts" data-tab="posts" data-loaded="1"', $body);
        self::assertStringContainsString('id="tab-threads" data-tab="threads" data-loaded="0"', $body);
        self::assertStringContainsString('tab-link tab-link--active" data-target="#tab-posts" data-tab="posts"', $body);
    }

    public function testHtmxRequestReturnsPartialTabContentOnly(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = (new Psr7Request('GET', '/u/tab_tester-' . $this->user->id . '?tab=posts'))
            ->withQueryParams(['tab' => 'posts'])
            ->withHeader('HX-Request', 'true');
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringNotContainsString('<!DOCTYPE html>', $body);
        self::assertStringNotContainsString('<div class="tabs">', $body);
        self::assertStringContainsString('status-card', $body);
        self::assertStringContainsString('fa-pen-nib', $body);
    }

    public function testBoostedHtmxRequestReturnsFullProfilePage(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = (new Psr7Request('GET', '/u/tab_tester-' . $this->user->id))
            ->withHeader('HX-Request', 'true')
            ->withHeader('HX-Boosted', 'true');
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringContainsString('<!DOCTYPE html>', $body);
        self::assertStringContainsString('<div class="tabs"', $body);
    }

    public function testXmlHttpRequestReturnsPartialTabContentOnly(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = (new Psr7Request('GET', '/u/tab_tester-' . $this->user->id . '?tab=about'))
            ->withQueryParams(['tab' => 'about'])
            ->withHeader('X-Requested-With', 'XMLHttpRequest');
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringNotContainsString('<!DOCTYPE html>', $body);
        self::assertStringContainsString('status-card', $body);
        self::assertStringContainsString('fa-address-card', $body);
    }

    public function testInvalidTabFallsBackToThreads(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo, $postRepo);

        $req = (new Psr7Request('GET', '/u/tab_tester-' . $this->user->id . '?tab=invalid_tab'))
            ->withQueryParams(['tab' => 'invalid_tab']);
        $res = $controller->profile($req, 'tab_tester', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
        $body = (string)$res->getBody();

        self::assertStringContainsString('id="tab-threads" data-tab="threads" data-loaded="1"', $body);
    }
}
