<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Admin\Queue\QueueAdminService;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Database\Connection;
use App\Domain\Entities\FailedJob;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;
use App\Plugins\AnalyticsDashboardPlugin\Services\AnalyticsDashboardService;
use App\Plugins\AnalyticsDashboardPlugin\Services\SearchQueryRecorder;
use App\Plugins\ReputationStorePlugin\Repositories\DatabaseReputationStoreRepository;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;
use App\Plugins\SecurityEnhancementsPlugin\Services\LoginSecurityService;
use App\View\Components\Forum\ThreadListComponent;
use App\View\ResponsivePicture;
use PHPUnit\Framework\TestCase;

final class RoadmapV22FeaturesTest extends TestCase
{
    private Connection $connection;
    private EntityStoreInterface $entities;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = app(Connection::class);
        $this->entities = app(EntityStoreInterface::class);
        $this->connection->getPdo()->exec('DELETE FROM user_quest_progress');
        $this->connection->getPdo()->exec('DELETE FROM reputation_purchases');
    }

    public function testReputationQuestsPurchasesAndEntitlementsPersist(): void
    {
        $user = $this->entities->find(User::class, 1);
        self::assertInstanceOf(User::class, $user);
        $user->reputation = 1000;
        $this->entities->save($user);

        $repository = new DatabaseReputationStoreRepository($this->connection);
        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->entities);
        $service = new ReputationStoreService($repository, $userRepo);
        $completed = $service->record((int)$user->id, 'thread_created');
        self::assertCount(1, $completed);

        $items = $repository->activeItems();
        self::assertNotEmpty($items);
        $purchase = $service->purchase((int)$user->id, (int)$items[0]->id);
        self::assertNotNull($purchase->id);
        self::assertSame($items[0]->type, $purchase->item_type);
        self::assertNotEmpty($repository->purchases((int)$user->id));
    }

    public function testSearchMissesFeedAnalyticsOpportunities(): void
    {
        $recorder = new SearchQueryRecorder(new \App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseSearchQueryLogRepository($this->entities));
        $recorder->record('threads', 'unanswered architecture topic', 0);
        $snapshot = (new AnalyticsDashboardService(new \App\Plugins\AnalyticsDashboardPlugin\Infrastructure\DatabaseAnalyticsQueryPort($this->connection)))->snapshot(7);

        self::assertArrayHasKey('traffic', $snapshot);
        self::assertArrayHasKey('moderation', $snapshot);
        self::assertSame('unanswered architecture topic', $snapshot['search_opportunities'][0]['query']);
    }

    public function testProgressiveLoginProtectionAndRemoteSessionRevocation(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user_id'] = 1;
        $security = new LoginSecurityService(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseLoginSecurityRepository($this->entities));
        $security->recordAttempt('security@example.test', '203.0.113.10', 'PHPUnit', false);
        $decision = $security->inspect('security@example.test', '203.0.113.10');
        self::assertSame(1, $decision['failures']);
        self::assertGreaterThanOrEqual(1, $decision['retry_after']);

        $security->recordAttempt('security@example.test', '203.0.113.10', 'PHPUnit', true, 1, 'TR', 'Istanbul');
        $sessions = $security->sessions(1);
        self::assertNotEmpty($sessions);
        self::assertTrue($security->revokeSession(1, (string)$sessions[0]['session_hash']));
        self::assertTrue($security->currentSessionRevoked(1));
    }

    public function testQueueBulkDeleteAndThresholdState(): void
    {
        $repository = new EntityFailedJobRepository($this->entities);
        $job = new FailedJob();
        $job->queue = 'default';
        $job->payload = '{}';
        $job->exception = 'failure';
        $repository->save($job);
        $service = new QueueAdminService($repository);

        self::assertSame(1, $service->bulk('delete', [(int)$job->id]));
        self::assertNull($service->getFailedJob((int)$job->id));
        self::assertArrayHasKey('threshold_exceeded', $service->getStats());
    }

    public function testHtmxPwaResponsiveMediaAndSemanticSignalsAreAvailable(): void
    {
        $threads = [];
        for ($id = 1; $id <= 10; $id++) {
            $threads[] = (object)['id' => $id, 'title' => 'Thread ' . $id, 'views' => $id, 'created_at' => '2026-09-03'];
        }
        $html = (new ThreadListComponent())->render([], ['threads' => $threads, 'thread_page' => 1, 'has_more_threads' => true]);
        self::assertStringContainsString('hx-trigger=', $html);
        self::assertStringContainsString('page=2', $html);

        $picture = ResponsivePicture::render('/image.jpg', ['webp' => [320 => '/image-320.webp'], 'avif' => [320 => '/image-320.avif']], 'Image');
        self::assertStringContainsString('image/avif', $picture);
        self::assertStringContainsString('320w', $picture);
        self::assertFileExists(dirname(__DIR__, 2) . '/resources/assets/js/pwa.js');

        $finder = new DefaultSimilarTopicFinder($this->connection);
        self::assertGreaterThan(50.0, $finder->calculateSimilarity('Docker setup on Ubuntu', 'Configure Docker for Ubuntu'));
        $moderation = (new DefaultAiModerator($this->connection))->evaluateContent('This is the worst useless fraud and scam ever');
        self::assertArrayHasKey('sentiment_score', $moderation);
        self::assertContains($moderation['moderation_action'], ['review', 'auto_flag']);
    }

    public function testRoadmapRoutesAreRegisteredWithSecurityMetadata(): void
    {
        $routes = \App\Core\FileLoader::load('routes.registry');
        foreach (['admin.analytics', 'admin.ai_assistant', 'admin.queue.bulk', 'api.v1.get.reputation_store', 'api.v1.get.security.sessions'] as $name) {
            self::assertArrayHasKey($name, $routes);
        }
        self::assertSame('system.logs', $routes['admin.analytics']['permission']);
        self::assertTrue($routes['api.v1.get.security.sessions']['authenticated']);
    }
}
