<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\ActivityApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseActivityItemRepository;
use App\Services\ActivityProjector;
use PHPUnit\Framework\TestCase;

final class ActivityStreamIntegrationTest extends TestCase
{
    private EntityManager $em;
    private DatabaseActivityItemRepository $activityRepo;
    private ActivityProjector $projector;
    private ActivityApiController $controller;
    private User $user;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->activityRepo = new DatabaseActivityItemRepository($this->em);
        $this->projector = new ActivityProjector($this->activityRepo);
        $this->controller = new ActivityApiController($this->activityRepo, new Translator());

        $this->user = new User();
        $this->user->username = 'activity_user';
        $this->user->email = 'act@example.com';
        $this->user->password_hash = 'hash';
        $this->em->save($this->user);
    }

    public function testProjectorCreatesActivities(): void
    {
        $threadActivity = $this->projector->projectThreadCreated(1, (int)$this->user->id, 'My First Thread');
        $this->assertNotNull($threadActivity);
        $this->assertSame('thread.created', $threadActivity->type);

        $postActivity = $this->projector->projectPostCreated(10, 1, (int)$this->user->id);
        $this->assertNotNull($postActivity);
        $this->assertSame('post.created', $postActivity->type);

        $badgeActivity = $this->projector->projectBadgeEarned(5, (int)$this->user->id, 'Early Adopter');
        $this->assertNotNull($badgeActivity);
        $this->assertSame('badge.earned', $badgeActivity->type);
    }

    public function testActivityApiEndpoints(): void
    {
        $this->projector->projectThreadCreated(100, (int)$this->user->id, 'Discussion Topic');
        $this->projector->projectBadgeEarned(200, (int)$this->user->id, 'Super Contributor');

        $reqFeed = new Psr7Request('GET', '/api/v1/activities/feed');
        $respFeed = $this->controller->getFeed($reqFeed);
        $this->assertSame(200, $respFeed->getStatusCode());

        $dataFeed = json_decode((string)$respFeed->getBody(), true);
        $this->assertTrue($dataFeed['success']);
        $this->assertGreaterThanOrEqual(2, $dataFeed['data']['count']);

        $reqUser = new Psr7Request('GET', "/api/v1/users/{$this->user->id}/activities");
        $respUser = $this->controller->getUserActivities($reqUser, (int)$this->user->id);
        $this->assertSame(200, $respUser->getStatusCode());

        $dataUser = json_decode((string)$respUser->getBody(), true);
        $this->assertTrue($dataUser['success']);
        $this->assertSame(2, $dataUser['data']['count']);
    }
}
