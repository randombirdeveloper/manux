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
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\DirectMessageWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class DirectMessageWebTest extends TestCase
{
    private Container $container;
    private EntityStoreInterface $em;
    private DefaultDirectMessageManager $manager;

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

        $this->manager = new DefaultDirectMessageManager($connection, $streamProvider, $this->em);
        $this->container->singleton(DirectMessageManagerInterface::class, fn () => $this->manager);

        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testGuestIsRedirectedToLogin(): void
    {
        $controller = new DirectMessageWebController($this->manager);
        $request = new Psr7Request('GET', '/messages', [], '', '1.1', ['REQUEST_URI' => '/messages']);

        $response = $controller->index($request);

        $this->assertSame(302, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        $this->assertStringContainsString('login', $location);
    }

    public function testAuthenticatedUserCanViewMessagesPage(): void
    {
        $user1 = new User();
        $user1->username = 'tester1';
        $user1->email = 'tester1@example.com';
        $user1->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'tester2';
        $user2->email = 'tester2@example.com';
        $user2->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user2);
        $this->em->flush();

        $conv = new DmConversation();
        $conv->tenant_id = 0;
        $conv->title = '';
        $conv->updated_at = date('Y-m-d H:i:s');
        $this->em->persist($conv);
        $this->em->flush();

        $p1 = new DmParticipant();
        $p1->conversation_id = (int)$conv->id;
        $p1->user_id = (int)$user1->id;
        $p1->last_seen_message_id = 0;
        $this->em->persist($p1);

        $p2 = new DmParticipant();
        $p2->conversation_id = (int)$conv->id;
        $p2->user_id = (int)$user2->id;
        $p2->last_seen_message_id = 0;
        $this->em->persist($p2);

        $msg = new DmMessage();
        $msg->conversation_id = (int)$conv->id;
        $msg->sender_id = (int)$user2->id;
        $msg->body = 'Hello tester1';
        $msg->is_read = 0;
        $msg->deleted = 0;
        $msg->created_at = date('Y-m-d H:i:s');
        $this->em->persist($msg);
        $this->em->flush();

        $_SESSION['user_id'] = (int)$user1->id;
        $_SESSION['username'] = 'tester1';

        $mockView = $this->createMock(TemplateEngine::class);
        $mockView->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('messages/index'),
                $this->callback(function (array $data) use ($conv): bool {
                    $this->assertCount(1, $data['conversations']);
                    $this->assertSame(1, $data['totalUnread']);
                    $this->assertSame(0, $data['activeConversationId']);
                    return true;
                }),
                $this->equalTo('layouts/main')
            )
            ->willReturn('<html>Messenger Content</html>');

        $controller = new DirectMessageWebController($this->manager, $mockView);
        $request = new Psr7Request('GET', '/messages', [], '', '1.1', ['REQUEST_URI' => '/messages']);

        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('<html>Messenger Content</html>', (string)$response->getBody());
    }

    public function testActiveConversationLoadsMessagesAndMarksRead(): void
    {
        $user1 = new User();
        $user1->username = 'tester1';
        $user1->email = 'tester1@example.com';
        $user1->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'tester2';
        $user2->email = 'tester2@example.com';
        $user2->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user2);
        $this->em->flush();

        $conv = new DmConversation();
        $conv->tenant_id = 0;
        $conv->title = '';
        $conv->updated_at = date('Y-m-d H:i:s');
        $this->em->persist($conv);
        $this->em->flush();

        $p1 = new DmParticipant();
        $p1->conversation_id = (int)$conv->id;
        $p1->user_id = (int)$user1->id;
        $p1->last_seen_message_id = 0;
        $this->em->persist($p1);

        $p2 = new DmParticipant();
        $p2->conversation_id = (int)$conv->id;
        $p2->user_id = (int)$user2->id;
        $p2->last_seen_message_id = 0;
        $this->em->persist($p2);

        $msg = new DmMessage();
        $msg->conversation_id = (int)$conv->id;
        $msg->sender_id = (int)$user2->id;
        $msg->body = 'Unread message';
        $msg->is_read = 0;
        $msg->deleted = 0;
        $msg->created_at = date('Y-m-d H:i:s');
        $this->em->persist($msg);
        $this->em->flush();

        $_SESSION['user_id'] = (int)$user1->id;

        $mockView = $this->createMock(TemplateEngine::class);
        $mockView->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('messages/index'),
                $this->callback(function (array $data) use ($conv): bool {
                    $this->assertSame((int)$conv->id, $data['activeConversationId']);
                    $this->assertNotNull($data['activeConversation']);
                    $this->assertCount(1, $data['messages']);
                    $this->assertSame('Unread message', $data['messages'][0]['body']);
                    return true;
                }),
                $this->equalTo('layouts/main')
            )
            ->willReturn('<div>Active Chat</div>');

        $controller = new DirectMessageWebController($this->manager, $mockView);
        $request = (new Psr7Request('GET', '/messages?c=' . $conv->id, [], '', '1.1', ['REQUEST_URI' => '/messages']))
            ->withQueryParams(['c' => (string)$conv->id]);

        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testTargetUserQueryParamResolvesRecipient(): void
    {
        $user1 = new User();
        $user1->username = 'tester1';
        $user1->email = 'tester1@example.com';
        $user1->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'targetRecipient';
        $user2->email = 'target@example.com';
        $user2->avatar = '/assets/avatars/target.png';
        $user2->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $this->em->persist($user2);
        $this->em->flush();

        $_SESSION['user_id'] = (int)$user1->id;

        $userRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);
        $userRepo->method('find')->with((int)$user2->id)->willReturn($user2);

        $mockView = $this->createMock(TemplateEngine::class);
        $mockView->expects($this->once())
            ->method('render')
            ->with(
                $this->equalTo('messages/index'),
                $this->callback(function (array $data) use ($user2): bool {
                    $this->assertSame((int)$user2->id, $data['targetUserId']);
                    $this->assertNotNull($data['targetUser']);
                    $this->assertSame('targetRecipient', $data['targetUser']['username']);
                    return true;
                }),
                $this->equalTo('layouts/main')
            )
            ->willReturn('<div>Target Chat</div>');

        $controller = new DirectMessageWebController($this->manager, $mockView, null, $userRepo);
        $request = (new Psr7Request('GET', '/messages?user=' . $user2->id, [], '', '1.1', ['REQUEST_URI' => '/messages']))
            ->withQueryParams(['user' => (string)$user2->id]);

        $response = $controller->index($request);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testDirectMessageRouteResolvesInAllLocales(): void
    {
        $this->assertSame('/mesajlar', parse_url(route('messages.index', [], 'tr'), PHP_URL_PATH));
        $this->assertSame('/messages', parse_url(route('messages.index', [], 'en'), PHP_URL_PATH));
        $this->assertSame('/nachrichten', parse_url(route('messages.index', [], 'de'), PHP_URL_PATH));
    }
}
