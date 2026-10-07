<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Report;
use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Api\V1\AdminModerationController;
use App\Http\Controllers\Api\V1\ClubApiController;
use App\Http\Controllers\Api\V1\KnowledgeBaseApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseModerationActionRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\Modules\Discovery\Application\Service\KnowledgeBaseService;
use App\Modules\Engagement\Application\Service\ClubService;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class AdminApiAuthorizationHardeningTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityReportRepository $reportRepo;
    private DatabaseModerationActionRepository $actionRepo;

    private \Tests\Support\TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        $this->lifecycle = new \Tests\Support\TestDatabaseLifecycle();
        $this->lifecycle->reset();

        $container = Container::getInstance() ?? new Container();
        Container::setInstance($container);

        $this->connection = $container->has(Connection::class) ? $container->get(Connection::class) : new Connection();
        $this->em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : new EntityManager($this->connection);
        $this->reportRepo = new EntityReportRepository($this->em);
        $this->actionRepo = new DatabaseModerationActionRepository($this->connection);
    }

    public function testRegularMemberIsDeniedAccessToAdminModerationReports(): void
    {
        $auth = new PrincipalAuthorizationFake([10 => 4], [10 => []]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $controller = new AdminModerationController($this->reportRepo, $this->actionRepo);
        $request = (new Psr7Request('GET', '/api/v1/admin/moderation/reports'))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', 10);

        $this->expectException(ForbiddenException::class);
        $controller->index($request);
    }

    public function testModeratorIsGrantedAccessToAdminModerationReports(): void
    {
        $auth = new PrincipalAuthorizationFake([20 => 2], [20 => ['moderation.review']]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $user = new User();
        $user->id = 20;
        $user->username = 'moderator_user';
        $user->email = 'mod@test.local';
        $user->password_hash = 'hash';
        $user->tenant_id = '1';
        $user->role = 'moderator';
        $this->em->save($user);

        $report = new Report();
        $report->id = 701;
        $report->reporter_id = 20;
        $report->target_type = 'thread';
        $report->target_id = 1;
        $report->reason = 'Spam content';
        $report->setStatus(\App\Domain\Enums\ReportStatus::PENDING);
        $report->revision = 1;
        $report->created_at = date('Y-m-d H:i:s');
        $this->reportRepo->save($report);

        $controller = new AdminModerationController($this->reportRepo, $this->actionRepo);
        $request = (new Psr7Request('GET', '/api/v1/admin/moderation/reports'))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', 20);

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testRegularMemberCannotReviewClubs(): void
    {
        $auth = new PrincipalAuthorizationFake([30 => 4], [30 => []]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $controller = new ClubApiController(new ClubService($this->em));
        $request = (new Psr7Request('POST', '/api/v1/admin/clubs/1/review'))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', 30)
            ->withParsedBody(['approve' => true]);

        $response = $controller->review($request, '1');
        self::assertSame(403, $response->getStatusCode());
    }

    public function testRegularMemberCannotAccessKnowledgeBaseAdminQueue(): void
    {
        $auth = new PrincipalAuthorizationFake([40 => 4], [40 => []]);
        Container::getInstance()->singleton(PrincipalAuthorizationInterface::class, fn () => $auth);

        $controller = new KnowledgeBaseApiController(new KnowledgeBaseService());
        $request = (new Psr7Request('GET', '/api/v1/admin/knowledge/queue'))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', 40);

        $this->expectException(ForbiddenException::class);
        $controller->adminQueue($request);
    }
}
