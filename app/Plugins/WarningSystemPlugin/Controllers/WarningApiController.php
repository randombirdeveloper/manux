<?php

declare(strict_types=1);

namespace App\Plugins\WarningSystemPlugin\Controllers;

use App\Application\Contracts\EntityStoreInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\WarningSystemPlugin\Entities\UserWarning;
use App\Plugins\WarningSystemPlugin\Entities\WarningReason;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;

class WarningApiController extends ApiController
{
    private EntityStoreInterface $em;
    private WarningEngine $engine;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?WarningEngine $engine = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
        $this->engine = $engine ?? new WarningEngine($this->em);
    }

    public function reasons(Psr7Request $request): Psr7Response
    {
        $reasons = $this->em->findBy(WarningReason::class, ['is_active' => 1], ['points' => 'ASC']);
        $data = array_map(static function (WarningReason $r): array {
            return [
                'id' => $r->id,
                'title' => $r->title,
                'points' => $r->points,
                'duration_days' => $r->duration_days,
            ];
        }, $reasons);

        return $this->jsonResponse(['data' => $data]);
    }

    public function userWarnings(Psr7Request $request, int $userId): Psr7Response
    {
        $warnings = $this->em->findBy(UserWarning::class, ['user_id' => $userId], ['id' => 'DESC']);
        $activePoints = $this->engine->getUserActiveWarningPoints($userId);

        $data = array_map(static function (UserWarning $w): array {
            return [
                'id' => $w->id,
                'user_id' => $w->user_id,
                'moderator_id' => $w->moderator_id,
                'reason_id' => $w->reason_id,
                'custom_reason' => $w->custom_reason,
                'points' => $w->points,
                'expires_at' => $w->expires_at,
                'status' => $w->status,
                'created_at' => $w->created_at,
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
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $targetUserId = (int)($body['user_id'] ?? 0);
        $reasonId = !empty($body['reason_id']) ? (int)$body['reason_id'] : null;
        $customReason = !empty($body['custom_reason']) ? (string)$body['custom_reason'] : null;
        $customPoints = !empty($body['points']) ? (int)$body['points'] : null;
        $durationDays = !empty($body['duration_days']) ? (int)$body['duration_days'] : null;

        if ($targetUserId <= 0) {
            return $this->errorResponse(__('validation.required', ['field' => 'user_id']), 422);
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
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $success = $this->engine->revokeWarning($id, $currentUserId);

        if (!$success) {
            return $this->errorResponse(__('plugins.warning_system.not_found'), 404);
        }

        return $this->jsonResponse(['message' => __('plugins.warning_system.revoked_success')]);
    }
}
