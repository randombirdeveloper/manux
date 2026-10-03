<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\SubscriptionLevel;
use App\Exceptions\UnauthorizedException;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;

final class ThreadSubscriptionLevelTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerSubscriptionRepository $subRepo;
    private EntityManagerThreadRepository $threadRepo;
    private Translator $translator;
    private User $user;
    private Thread $thread;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->subRepo = new EntityManagerSubscriptionRepository($this->em);
        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->translator = new Translator();

        $this->user = new User();
        $this->user->username = 'subscriber';
        $this->user->email = 'sub@example.com';
        $this->user->password_hash = 'hash';
        $this->em->save($this->user);

        $cat = new Category();
        $cat->name = 'General';
        $cat->slug = 'general';
        $this->em->save($cat);

        $this->thread = new Thread();
        $this->thread->category_id = (int)$cat->id;
        $this->thread->user_id = (int)$this->user->id;
        $this->thread->title = 'Subscribed Topic';
        $this->thread->slug = 'subscribed-topic';
        $this->threadRepo->save($this->thread);
    }

    public function testGetSubscriptionReturnsNormalWhenNotSubscribed(): void
    {
        $controller = new SubscriptionApiController($this->subRepo, $this->translator);
        $req = (new Psr7Request('GET', "/api/v1/threads/{$this->thread->id}/subscription"))->withAttribute('auth_user_id', (int)$this->user->id);

        $resp = $controller->getSubscription($req, (int)$this->thread->id);
        $this->assertSame(200, $resp->getStatusCode());

        $data = json_decode((string)$resp->getBody(), true);
        $this->assertFalse($data['data']['subscribed']);
        $this->assertSame('normal', $data['data']['level']);
    }

    public function testUpdateSubscriptionLevel(): void
    {
        $controller = new SubscriptionApiController($this->subRepo, $this->translator);

        $reqMuted = (new Psr7Request('PUT', "/api/v1/threads/{$this->thread->id}/subscription", [], json_encode(['level' => 'muted'])))->withAttribute('auth_user_id', (int)$this->user->id);
        $respMuted = $controller->updateSubscription($reqMuted, (int)$this->thread->id);
        $this->assertSame(200, $respMuted->getStatusCode());

        $dataMuted = json_decode((string)$respMuted->getBody(), true);
        $this->assertTrue($dataMuted['data']['subscribed']);
        $this->assertSame('muted', $dataMuted['data']['level']);

        $reqGet = (new Psr7Request('GET', "/api/v1/threads/{$this->thread->id}/subscription"))->withAttribute('auth_user_id', (int)$this->user->id);
        $respGet = $controller->getSubscription($reqGet, (int)$this->thread->id);
        $dataGet = json_decode((string)$respGet->getBody(), true);
        $this->assertTrue($dataGet['data']['subscribed']);
        $this->assertSame('muted', $dataGet['data']['level']);

        $reqUnsub = (new Psr7Request('PUT', "/api/v1/threads/{$this->thread->id}/subscription", [], json_encode(['level' => 'none'])))->withAttribute('auth_user_id', (int)$this->user->id);
        $respUnsub = $controller->updateSubscription($reqUnsub, (int)$this->thread->id);
        $this->assertSame(200, $respUnsub->getStatusCode());
        $dataUnsub = json_decode((string)$respUnsub->getBody(), true);
        $this->assertFalse($dataUnsub['data']['subscribed']);
    }

    public function testUnauthorizedThrowsException(): void
    {
        $controller = new SubscriptionApiController($this->subRepo, $this->translator);
        $req = new Psr7Request('GET', "/api/v1/threads/{$this->thread->id}/subscription");

        $this->expectException(UnauthorizedException::class);
        $controller->getSubscription($req, (int)$this->thread->id);
    }
}
