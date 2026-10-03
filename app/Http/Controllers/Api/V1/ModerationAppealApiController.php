<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Response;
use App\Moderation\Services\AppealService;
use Psr\Http\Message\ServerRequestInterface;

final class ModerationAppealApiController extends ApiController
{
    private AppealService $appealService;

    public function __construct(?AppealService $appealService = null)
    {
        parent::__construct();
        $this->appealService = $appealService ?? app(AppealService::class);
    }

    public function submit(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $targetType = trim((string)($body['target_type'] ?? 'post'));
        $targetId = (int)($body['target_id'] ?? 0);
        $reason = trim((string)($body['reason'] ?? ''));
        $verdictId = isset($body['verdict_id']) ? (int)$body['verdict_id'] : null;

        if ($targetId <= 0 || $reason === '') {
            return $this->jsonError('validation.required', 422);
        }

        $appeal = $this->appealService->createAppeal($userId, $targetType, $targetId, $reason, $verdictId, $tenantId);
        return $this->jsonResponse($appeal);
    }

    public function myAppeals(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $appeals = $this->appealService->getUserAppeals($userId, $tenantId);
        return $this->jsonResponse([
            'appeals' => $appeals,
        ]);
    }

    public function queue(ServerRequestInterface $request): Psr7Response
    {
        $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $pending = $this->appealService->getPendingAppeals($tenantId);
        return $this->jsonResponse([
            'pending_appeals' => $pending,
        ]);
    }

    public function review(ServerRequestInterface $request): Psr7Response
    {
        $moderatorId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $appealId = (int)($request->getAttribute('id') ?? 0);
        $body = (array)$request->getParsedBody();

        if ($appealId <= 0) {
            $appealId = (int)($body['appeal_id'] ?? 0);
        }

        $decision = trim((string)($body['decision'] ?? 'approved'));
        $notes = isset($body['notes']) ? (string)$body['notes'] : null;

        if ($appealId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $success = $this->appealService->reviewAppeal($appealId, $decision, $notes, $moderatorId, $tenantId);
            if (!$success) {
                return $this->jsonError('errors.not_found', 404);
            }

            return $this->jsonResponse([
                'message' => 'moderation.appeal_resolved',
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }
}
