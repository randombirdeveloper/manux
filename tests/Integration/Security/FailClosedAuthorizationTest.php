<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Core\Container;
use App\Domain\Repositories\ModerationActionRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Api\V1\AdminModerationController;
use App\Http\Controllers\Api\V1\ClubApiController;
use App\Http\Controllers\Api\V1\KnowledgeBaseApiController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class FailClosedAuthorizationTest extends TestCase
{
    private ?Container $originalContainer = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalContainer = Container::getInstance();
    }

    protected function tearDown(): void
    {
        if ($this->originalContainer !== null) {
            Container::setInstance($this->originalContainer);
        }
        parent::tearDown();
    }

    public function testKnowledgeBaseEnsureAdminAccessFailsClosedWhenAuthorizationServiceMissing(): void
    {
        $isolatedContainer = new Container();
        Container::setInstance($isolatedContainer);

        $controller = new KnowledgeBaseApiController(null, null);
        $request = (new Psr7Request('GET', '/api/v1/admin/knowledge/queue'))->withAttribute('auth_user_id', 10);

        $this->expectException(ForbiddenException::class);
        $controller->adminQueue($request);
    }

    public function testClubReviewFailsClosedWhenAuthorizationServiceMissing(): void
    {
        $isolatedContainer = new Container();
        Container::setInstance($isolatedContainer);

        $controller = new ClubApiController();
        $request = (new Psr7Request('POST', '/api/v1/clubs/5/review'))->withAttribute('auth_user_id', 10);

        $response = $controller->review($request, '5');

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testAdminModerationFailsClosedWhenAuthorizationServiceMissing(): void
    {
        $isolatedContainer = new Container();
        Container::setInstance($isolatedContainer);

        $reportRepo = $this->createMock(ReportRepositoryInterface::class);
        $actionRepo = $this->createMock(ModerationActionRepositoryInterface::class);

        $controller = new AdminModerationController($reportRepo, $actionRepo, null);
        $request = (new Psr7Request('GET', '/api/v1/admin/moderation/reports'))->withAttribute('auth_user_id', 10);

        $this->expectException(ForbiddenException::class);
        $controller->index($request);
    }
}
