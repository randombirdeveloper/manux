<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\ModerationAction;
use App\Domain\Entities\Report;
use App\Domain\Repositories\ModerationActionRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\ReportRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class AdminModerationController extends ApiController
{
    private ReportRepositoryInterface $reportRepo;
    private ModerationActionRepositoryInterface $actionRepo;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?ReportRepositoryInterface $reportRepo = null,
        ?ModerationActionRepositoryInterface $actionRepo = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->reportRepo = $reportRepo ?? app(ReportRepositoryInterface::class);
        $this->actionRepo = $actionRepo ?? app(ModerationActionRepositoryInterface::class);
        $this->authorization = $authorization;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $this->ensureModeratorAccess($request);
        $params = $request->getQueryParams();
        $status = isset($params['status']) ? trim((string)$params['status']) : null;
        $assignedTo = isset($params['assigned_to']) ? trim((string)$params['assigned_to']) : null;

        $criteria = [];
        if ($status !== null && $status !== '') {
            $reportStatus = \App\Domain\Enums\ReportStatus::tryFromValue($status);
            $criteria['status'] = $reportStatus !== null ? $reportStatus->value : $status;
        }
        if ($assignedTo !== null && $assignedTo !== '') {
            if ($assignedTo === 'unassigned') {
                $criteria['assigned_to'] = null;
            } elseif (is_numeric($assignedTo)) {
                $criteria['assigned_to'] = (int)$assignedTo;
            }
        }

        $reports = $this->reportRepo->findBy($criteria, ['id' => 'DESC']);
        $data = array_map(static fn (Report $r): array => [
            'id' => $r->id,
            'reporter_id' => $r->reporter_id,
            'target_type' => $r->target_type,
            'target_id' => $r->target_id,
            'reason' => $r->reason,
            'status' => $r->getStatus()->toLegacyString(),
            'assigned_to' => $r->assigned_to,
            'revision' => $r->revision,
            'last_action_at' => $r->last_action_at,
            'created_at' => $r->created_at,
        ], $reports);

        return $this->jsonResponse($data);
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        $this->ensureModeratorAccess($request);
        $report = $this->reportRepo->findById($id);
        if (!$report instanceof Report) {
            return $this->jsonResponse(['error' => 'not_found', 'message' => __('admin.modules.moderation.not_found')], 404);
        }

        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';
        $actions = $this->actionRepo->findByReport($id, $tenantId);

        return $this->jsonResponse([
            'report' => [
                'id' => $report->id,
                'reporter_id' => $report->reporter_id,
                'target_type' => $report->target_type,
                'target_id' => $report->target_id,
                'reason' => $report->reason,
                'status' => $report->getStatus()->toLegacyString(),
                'assigned_to' => $report->assigned_to,
                'revision' => $report->revision,
                'last_action_at' => $report->last_action_at,
                'created_at' => $report->created_at,
            ],
            'actions' => array_map(static fn (ModerationAction $a): array => [
                'id' => $a->id,
                'moderator_id' => $a->moderator_id,
                'action_type' => $a->action_type,
                'note' => $a->note,
                'revision' => $a->revision,
                'created_at' => $a->created_at,
            ], $actions),
        ]);
    }

    public function assign(Psr7Request $request, int $id): Psr7Response
    {
        $this->ensureModeratorAccess($request);
        $report = $this->reportRepo->findById($id);
        if (!$report instanceof Report) {
            return $this->jsonResponse(['error' => 'not_found', 'message' => __('admin.modules.moderation.not_found')], 404);
        }

        $moderatorId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $assigneeId = isset($body['assigned_to']) && is_numeric($body['assigned_to']) ? (int)$body['assigned_to'] : $moderatorId;

        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $report->assigned_to = $assigneeId;
        $report->revision = $report->revision + 1;
        $report->last_action_at = date('Y-m-d H:i:s');
        $this->reportRepo->save($report);

        $action = new ModerationAction();
        $action->tenant_id = $tenantId;
        $action->report_id = $id;
        $action->moderator_id = $moderatorId;
        $action->action_type = 'assign';
        $action->note = isset($body['note']) && is_string($body['note']) ? trim($body['note']) : null;
        $action->revision = $report->revision;
        $this->actionRepo->save($action);

        return $this->jsonResponse([
            'id' => $report->id,
            'assigned_to' => $report->assigned_to,
            'revision' => $report->revision,
            'last_action_at' => $report->last_action_at,
        ]);
    }

    public function addNote(Psr7Request $request, int $id): Psr7Response
    {
        $this->ensureModeratorAccess($request);
        $report = $this->reportRepo->findById($id);
        if (!$report instanceof Report) {
            return $this->jsonResponse(['error' => 'not_found', 'message' => __('admin.modules.moderation.not_found')], 404);
        }

        $moderatorId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $noteText = isset($body['note']) ? trim((string)$body['note']) : '';

        if ($noteText === '') {
            return $this->jsonResponse(['error' => 'validation_error', 'message' => __('admin.modules.moderation.note_empty')], 422);
        }

        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $report->last_action_at = date('Y-m-d H:i:s');
        $this->reportRepo->save($report);

        $action = new ModerationAction();
        $action->tenant_id = $tenantId;
        $action->report_id = $id;
        $action->moderator_id = $moderatorId;
        $action->action_type = 'note';
        $action->note = $noteText;
        $action->revision = $report->revision;
        $this->actionRepo->save($action);

        return $this->jsonResponse([
            'action_id' => $action->id,
            'report_id' => $id,
            'note' => $action->note,
            'created_at' => $action->created_at,
        ]);
    }

    public function updateStatus(Psr7Request $request, int $id): Psr7Response
    {
        $this->ensureModeratorAccess($request);
        $report = $this->reportRepo->findById($id);
        if (!$report instanceof Report) {
            return $this->jsonResponse(['error' => 'not_found', 'message' => __('admin.modules.moderation.not_found')], 404);
        }

        $moderatorId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $newStatus = isset($body['status']) ? trim((string)$body['status']) : '';
        $expectedRev = isset($body['revision']) && is_numeric($body['revision']) ? (int)$body['revision'] : null;

        $statusEnum = \App\Domain\Enums\ReportStatus::tryFromValue($newStatus);
        if ($statusEnum === null) {
            return $this->jsonResponse(['error' => 'invalid_status', 'message' => __('admin.modules.moderation.invalid_status')], 422);
        }

        $currentRev = (int)$report->revision;
        if ($expectedRev !== null && $expectedRev < $currentRev) {
            return $this->jsonResponse([
                'error' => 'revision_conflict',
                'message' => __('admin.modules.moderation.revision_conflict'),
                'current_report' => [
                    'id' => $report->id,
                    'status' => $report->getStatus()->toLegacyString(),
                    'assigned_to' => $report->assigned_to,
                    'revision' => $currentRev,
                    'last_action_at' => $report->last_action_at,
                ],
            ], 409);
        }

        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $report->setStatus($statusEnum);
        $report->revision = $currentRev + 1;
        $report->last_action_at = date('Y-m-d H:i:s');
        $this->reportRepo->save($report);

        $action = new ModerationAction();
        $action->tenant_id = $tenantId;
        $action->report_id = $id;
        $action->moderator_id = $moderatorId;
        $action->action_type = 'status_change';
        $action->note = isset($body['note']) && is_string($body['note']) ? trim($body['note']) : __('admin.modules.moderation.status_changed_to', ['status' => $newStatus]);
        $action->revision = $report->revision;
        $this->actionRepo->save($action);

        return $this->jsonResponse([
            'id' => $report->id,
            'status' => $report->getStatus()->toLegacyString(),
            'revision' => $report->revision,
            'last_action_at' => $report->last_action_at,
        ]);
    }

    private function ensureModeratorAccess(Psr7Request $request): int
    {
        $userId = $this->authenticatedUserId($request);
        $auth = $this->authorization;
        if ($auth === null) {
            $container = \App\Core\Container::getInstance();
            $auth = $container->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                ? $container->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                : null;
        }
        if ($auth === null) {
            throw new \App\Exceptions\ForbiddenException(__('errors.forbidden'));
        }
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
        $isSuper = $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT, $tenantDbId);
        if (!$isSuper && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $tenantDbId) && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::REVIEW_MODERATION, $tenantDbId) && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_VIEW, $tenantDbId)) {
            throw new \App\Exceptions\ForbiddenException(__('errors.forbidden'));
        }
        return $userId;
    }
}
