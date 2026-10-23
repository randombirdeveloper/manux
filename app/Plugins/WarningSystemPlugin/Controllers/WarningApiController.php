<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;

class WarningApiController extends ApiController
{
    private WarningRepositoryInterface $warningRepository;
    private WarningReasonRepositoryInterface $reasonRepository;
    private WarningEngine $engine;

    public function __construct(
        ?WarningRepositoryInterface $warningRepository = null,
        ?WarningEngine $engine = null,
        ?WarningReasonRepositoryInterface $reasonRepository = null
    ) {
        $this->warningRepository = $warningRepository ?? app(WarningRepositoryInterface::class);
        $this->reasonRepository = $reasonRepository ?? app(WarningReasonRepositoryInterface::class);
        $this->engine = $engine ?? new WarningEngine($this->warningRepository);
    }

    public function reasons(Psr7Request $request): Psr7Response
    {
        $allReasons = $this->reasonRepository->findAll();
        $data = [];
        foreach ($allReasons as $r) {
            $rArr = (array)$r;
            if (!empty($rArr['is_active'])) {
                $data[] = [
                    'id' => (int)($rArr['id'] ?? 0),
                    'title' => (string)($rArr['title'] ?? ''),
                    'points' => (int)($rArr['points'] ?? 0),
                    'duration_days' => (int)($rArr['duration_days'] ?? 0),
                ];
            }
        }
        usort($data, static fn ($a, $b) => $a['points'] <=> $b['points']);

        return $this->jsonResponse(['data' => $data]);
    }

    public function userWarnings(Psr7Request $request, int $userId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if ($currentUserId !== $userId && !$this->isAuthorizedModerator($request, $currentUserId)) {
            return $this->jsonError('errors.forbidden', 403);
        }

        $warnings = $this->warningRepository->findByUser($userId);
        $activePoints = $this->engine->getUserActiveWarningPoints($userId);

        $data = array_map(static function ($w): array {
            $wArr = (array)$w;
            return [
                'id' => $wArr['id'] ?? null,
                'user_id' => (int)($wArr['user_id'] ?? 0),
                'moderator_id' => (int)($wArr['moderator_id'] ?? 0),
                'reason_id' => isset($wArr['reason_id']) ? (int)$wArr['reason_id'] : null,
                'custom_reason' => $wArr['custom_reason'] ?? null,
                'points' => (int)($wArr['points'] ?? 0),
                'expires_at' => $wArr['expires_at'] ?? null,
                'status' => (string)($wArr['status'] ?? ''),
                'created_at' => (string)($wArr['created_at'] ?? ''),
            ];
        }, $warnings);

        return $this->jsonResponse([
            'data' => $data,
            'active_points' => $activePoints,
            'is_banned' => $activePoints >= 100,
        ]);
    }

    public function issue(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->isAuthorizedModerator($request, $currentUserId)) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $targetUserId = (int)($body['user_id'] ?? 0);
        $reasonId = !empty($body['reason_id']) ? (int)$body['reason_id'] : null;
        $customReason = !empty($body['custom_reason']) ? (string)$body['custom_reason'] : null;
        $customPoints = !empty($body['points']) ? (int)$body['points'] : null;
        $durationDays = !empty($body['duration_days']) ? (int)$body['duration_days'] : null;

        if ($targetUserId <= 0) {
            return $this->jsonError('validation.required', 422, ['field' => 'user_id']);
        }

        $warning = $this->engine->issueWarning(
            $targetUserId,
            $currentUserId,
            $reasonId,
            $customReason,
            $customPoints,
            $durationDays
        );

        $newTotal = $this->engine->getUserActiveWarningPoints($targetUserId);

        return $this->jsonResponse([
            'message' => __('plugins.warning_system.issued_success'),
            'warning_id' => $warning->id,
            'total_points' => $newTotal,
            'auto_banned' => $newTotal >= 100,
        ], 201);
    }

    public function revoke(Psr7Request $request, int $id): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->isAuthorizedModerator($request, $currentUserId)) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $success = $this->engine->revokeWarning($id, $currentUserId);

        if (!$success) {
            return $this->jsonError('plugins.warning_system.not_found', 404);
        }

        return $this->jsonResponse(['message' => __('plugins.warning_system.revoked_success')]);
    }

    private function isAuthorizedModerator(Psr7Request $request, int $userId): bool
    {
        if ($userId === 1) {
            return true;
        }

        $roleId = (int)($request->getAttribute('role_id') ?? ($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0)));
        if (in_array($roleId, [1, 3], true)) {
            return true;
        }

        if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
            $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
            return $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT, $tenantDbId)
                || $auth->allows($userId, \App\Domain\Enums\SystemCapability::MODERATION_VIEW, $tenantDbId)
                || $auth->allows($userId, \App\Domain\Enums\SystemCapability::REVIEW_MODERATION, $tenantDbId)
                || $auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $tenantDbId);
        }

        return false;
    }
}
