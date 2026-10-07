<?php

declare(strict_types=1);

namespace Tests\Integration\DirectMessage;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\DmChatApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class DirectMessageRecipientSearchTest extends TestCase
{
    private Container $container;
    private EntityStoreInterface $em;
    private DmChatApiController $controller;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->em = new EntityManager($connection);
        $this->container->singleton(EntityStoreInterface::class, fn () => $this->em);

        $streamProvider = new DefaultRealtimeStreamProvider($this->em);
        $this->container->singleton(RealtimeStreamProviderInterface::class, fn () => $streamProvider);

        $userRepo = new EntityManagerUserRepository($this->em);
        $this->container->singleton(UserRepositoryInterface::class, fn () => $userRepo);

        $manager = new DefaultDirectMessageManager($connection, $streamProvider, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $manager);

        $this->controller = new DmChatApiController($manager);
    }

    public function testUnauthenticatedUserCannotSearchRecipients(): void
    {
        $request = new Psr7Request('GET', '/api/v1/dm/recipients?q=al');
        $response = $this->controller->recipients($request);

        $this->assertSame(401, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        $this->assertFalse($body['success']);
    }

    public function testQueryUnderTwoCharactersReturnsEmptyList(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/dm/recipients?q=a'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->recipients($request);
        $this->assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame(0, $body['data']['count']);
        $this->assertSame([], $body['data']['users']);
    }

    public function testSearchReturnsMatchingUsersExcludingSelf(): void
    {
        $alice = new User([
            'username' => 'alice',
            'email' => 'alice@example.com',
            'password_hash' => 'hash',
            'role_id' => Role::ROLE_MEMBER,
            'is_active' => true,
        ]);
        $this->em->save($alice);

        $albert = new User([
            'username' => 'albert',
            'email' => 'albert@example.com',
            'password_hash' => 'hash',
            'role_id' => Role::ROLE_MEMBER,
            'is_active' => true,
        ]);
        $this->em->save($albert);

        $bob = new User([
            'username' => 'bob',
            'email' => 'bob@example.com',
            'password_hash' => 'hash',
            'role_id' => Role::ROLE_MEMBER,
            'is_active' => true,
        ]);
        $this->em->save($bob);

        $request = (new Psr7Request('GET', '/api/v1/dm/recipients?q=al'))
            ->withAttribute('auth_user_id', (int)$alice->id);

        $response = $this->controller->recipients($request);
        $this->assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertSame(1, $body['data']['count']);
        $this->assertSame('albert', $body['data']['users'][0]['username']);
        $this->assertArrayHasKey('id', $body['data']['users'][0]);
        $this->assertArrayHasKey('avatar_url', $body['data']['users'][0]);
    }
}
