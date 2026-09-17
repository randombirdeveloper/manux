<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Routing\RouteCatalog;
use App\Core\Routing\RouteRegistrar;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\UserWebController;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;

final class UserProfileSlugAccessTest extends TestCase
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
        $user->username = 'ahmet_kaya';
        $user->email = 'ahmet@example.com';
        $user->password_hash = password_hash('secret', PASSWORD_BCRYPT);
        $this->em->save($user);

        $this->user = $user;

        RouteCatalog::getDefaultInstance()->reset();
        RouteCatalog::getDefaultInstance()->ensureLoaded();
    }

    public function testProfileAccessWithValidUsernameAndIdReturns200(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);

        $req = new Psr7Request('GET', '/u/ahmet_kaya-' . $this->user->id);
        $res = $controller->profile($req, 'ahmet_kaya', (int)$this->user->id);

        self::assertSame(200, $res->getStatusCode());
    }

    public function testProfileAccessWithPureIdFailsWith404(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);

        $req = new Psr7Request('GET', '/u/' . $this->user->id);
        $res = $controller->profile($req, (string)$this->user->id);

        self::assertSame(404, $res->getStatusCode());
    }

    public function testProfileAccessWithCompositeSlug(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);

        $req = new Psr7Request('GET', '/u/ahmet_kaya-' . $this->user->id);
        $res = $controller->profile($req, '', null, 'ahmet_kaya-' . $this->user->id);

        self::assertSame(200, $res->getStatusCode());
    }

    public function testProfileAccessWithMismatchedUsernameRedirects301(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);

        $req = new Psr7Request('GET', '/u/wrongname-' . $this->user->id);
        $res = $controller->profile($req, 'wrongname', (int)$this->user->id);

        self::assertSame(301, $res->getStatusCode());
        self::assertTrue($res->hasHeader('Location'));
        self::assertStringContainsString('ahmet', $res->getHeaderLine('Location'));
    }

    public function testProfileAccessWithNonExistentIdReturns404(): void
    {
        $userRepo = new EntityManagerUserRepository($this->em);
        $threadRepo = new EntityManagerThreadRepository($this->em);
        $controller = new UserWebController($userRepo, $threadRepo);

        $req = new Psr7Request('GET', '/u/someuser-999999');
        $res = $controller->profile($req, 'someuser', 999999);

        self::assertSame(404, $res->getStatusCode());
    }

    public function testRouterRejectsPureNumericIdRoutePath(): void
    {
        $router = new Router();
        $registrar = new RouteRegistrar($router);
        $registrar->registerWebRoutes();

        $reqPureId = new Psr7Request('GET', '/kullanici/' . $this->user->id);
        $resPureId = $router->handle($reqPureId);
        self::assertSame(404, $resPureId->getStatusCode());

        $reqPureIdEn = new Psr7Request('GET', '/user/' . $this->user->id);
        $resPureIdEn = $router->handle($reqPureIdEn);
        self::assertSame(404, $resPureIdEn->getStatusCode());

        $reqPureIdFallback = new Psr7Request('GET', '/u/' . $this->user->id);
        $resPureIdFallback = $router->handle($reqPureIdFallback);
        self::assertSame(404, $resPureIdFallback->getStatusCode());
    }
}
