<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\ModerationAction;
use App\Domain\Entities\Report;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\AdminModerationController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseModerationActionRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class AdminModerationWorkspaceTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityReportRepository $reportRepo;
    private DatabaseModerationActionRepository $actionRepo;
    private AdminModerationController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
        $this->reportRepo = new EntityReportRepository($this->em);
        $this->actionRepo = new DatabaseModerationActionRepository($this->connection);
        $roles = [];
        $perms = [];
        for ($i = 300; $i <= 310; $i++) {
            $roles[$i] = 3;
            $perms[$i] = ['moderation.review', 'report.view'];
        }
        $auth = new PrincipalAuthorizationFake($roles, $perms);
        $this->controller = new AdminModerationController($this->reportRepo, $this->actionRepo, $auth);
    }

    private function createTestUser(int $id, string $username): User
    {
        $user = new User();
        $user->id = $id;
        $user->username = $username;
        $user->email = "{$username}@example.com";
        $user->password_hash = 'secret_hash';
        $user->tenant_id = '1';
        $user->role = 'moderator';
        $this->em->save($user);
        return $user;
    }

    private function createTestReport(int $id, int $reporterId): Report
    {
        $report = new Report();
        $report->id = $id;
        $report->reporter_id = $reporterId;
        $report->target_type = 'thread';
        $report->target_id = 999;
        $report->reason = 'Spam promotion link';
        $report->setStatus(\App\Domain\Enums\ReportStatus::PENDING);
        $report->assigned_to = null;
        $report->revision = 1;
        $report->created_at = date('Y-m-d H:i:s');
        $this->reportRepo->save($report);
        return $report;
    }

    public function testListReportsFiltersByStatusAndAssignment(): void
    {
        $user = $this->createTestUser(301, 'reporter301');
        $report = $this->createTestReport(501, $user->id);

        $request = (new Psr7Request('GET', '/api/v1/admin/moderation/reports?status=pending'))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', 301);

        $response = $this->controller->index($request);
        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertIsArray($payload['data']);

        $found = false;
        foreach ($payload['data'] as $item) {
            if ((int)$item['id'] === $report->id) {
                $found = true;
                self::assertSame('pending', $item['status']);
                self::assertSame('Spam promotion link', $item['reason']);
            }
        }
        self::assertTrue($found);
    }

    public function testAssignReportUpdatesAssigneeAndLogsAction(): void
    {
        $mod = $this->createTestUser(302, 'mod302');
        $reporter = $this->createTestUser(303, 'reporter303');
        $report = $this->createTestReport(502, $reporter->id);

        $request = (new Psr7Request('POST', "/api/v1/admin/moderation/reports/{$report->id}/assign"))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', $mod->id)
            ->withParsedBody(['assigned_to' => $mod->id, 'note' => 'I am taking this report']);

        $response = $this->controller->assign($request, $report->id);
        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertSame($mod->id, (int)$payload['data']['assigned_to']);
        self::assertSame(2, (int)$payload['data']['revision']);

        $actions = $this->actionRepo->findByReport($report->id, '1');
        self::assertNotEmpty($actions);
        self::assertSame('assign', $actions[0]->action_type);
        self::assertSame($mod->id, $actions[0]->moderator_id);
    }

    public function testAddNoteAppendsAuditTrailWithoutModifyingStatus(): void
    {
        $mod = $this->createTestUser(304, 'mod304');
        $reporter = $this->createTestUser(305, 'reporter305');
        $report = $this->createTestReport(503, $reporter->id);

        $request = (new Psr7Request('POST', "/api/v1/admin/moderation/reports/{$report->id}/notes"))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', $mod->id)
            ->withParsedBody(['note' => 'Checked user post history, suspicious activity found.']);

        $response = $this->controller->addNote($request, $report->id);
        self::assertSame(200, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertSame('Checked user post history, suspicious activity found.', $payload['data']['note']);

        $actions = $this->actionRepo->findByReport($report->id, '1');
        self::assertCount(1, $actions);
        self::assertSame('note', $actions[0]->action_type);
    }

    public function testUpdateStatusEnforcesRevisionConcurrencyAndPreventsStaleOverwrite(): void
    {
        $mod = $this->createTestUser(306, 'mod306');
        $reporter = $this->createTestUser(307, 'reporter307');
        $report = $this->createTestReport(504, $reporter->id);

        $validRequest = (new Psr7Request('PUT', "/api/v1/admin/moderation/reports/{$report->id}/status"))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', $mod->id)
            ->withParsedBody([
                'status' => 'investigating',
                'revision' => 1,
                'note' => 'Starting investigation',
            ]);

        $validResponse = $this->controller->updateStatus($validRequest, $report->id);
        self::assertSame(200, $validResponse->getStatusCode());

        $validPayload = json_decode((string)$validResponse->getBody(), true);
        self::assertTrue($validPayload['success']);
        self::assertSame('investigating', $validPayload['data']['status']);
        self::assertSame(2, (int)$validPayload['data']['revision']);

        $staleRequest = (new Psr7Request('PUT', "/api/v1/admin/moderation/reports/{$report->id}/status"))
            ->withAttribute('tenant_id', '1')
            ->withAttribute('auth_user_id', $mod->id)
            ->withParsedBody([
                'status' => 'resolved',
                'revision' => 1,
            ]);

        $staleResponse = $this->controller->updateStatus($staleRequest, $report->id);
        self::assertSame(409, $staleResponse->getStatusCode());

        $conflictPayload = json_decode((string)$staleResponse->getBody(), true);
        self::assertFalse($conflictPayload['success']);
        self::assertSame('revision_conflict', $conflictPayload['error']);
        self::assertSame(2, (int)$conflictPayload['data']['current_report']['revision']);
        self::assertSame('investigating', $conflictPayload['data']['current_report']['status']);
    }
}
