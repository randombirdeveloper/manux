<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\User;
use App\Domain\Entities\WarningReason;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningReasonRepositoryInterface;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;

final class ModerationWarningController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ModerationPermissionService $permissions,
        private readonly WarningEngine $warningEngine,
        private readonly ?WarningRepositoryInterface $warningRepository = null,
        private readonly ?WarningReasonRepositoryInterface $reasonRepository = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $allWarnings = $this->warningRepository?->all() ?? [];
        $reasons = $this->reasonRepository?->findAll() ?? [];

        return $this->render('moderation/warnings/index', [
            'activeRoute' => 'moderation.warnings',
            'pageTitle' => $this->trans('moderation.warnings'),
            'warnings' => $allWarnings,
            'reasons' => $reasons,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $body = $this->getRequestBody($request);

        $targetUserId = (int)($body['target_user_id'] ?? 0);
        $reasonId = isset($body['reason_id']) && (int)$body['reason_id'] > 0 ? (int)$body['reason_id'] : null;
        $customReason = trim((string)($body['custom_reason'] ?? ''));
        $customPoints = isset($body['points']) && (int)$body['points'] > 0 ? (int)$body['points'] : null;
        $durationDays = isset($body['duration_days']) && (int)$body['duration_days'] > 0 ? (int)$body['duration_days'] : null;

        $targetUser = $this->users?->find($targetUserId);
        if (!$targetUser instanceof User) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.warnings');
        }

        if ($this->permissions->isTargetProtected($targetUserId) && !$this->permissions->isSuperAdmin($userId)) {
            $this->flashError($this->trans('moderation.cannot_penalize_staff'));
            return $this->redirectRoute('moderation.warnings');
        }

        if (!$this->permissions->canWarnUser($userId, $targetUserId)) {
            $this->flashError($this->trans('moderation.access_denied'));
            return $this->redirectRoute('moderation.warnings');
        }

        $this->warningEngine->issueWarning($targetUserId, $userId, $reasonId, $customReason, $customPoints, $durationDays);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.warnings');
    }

    public function revoke(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $warningId = (int)$this->getRouteParam($request, 'id', 0);

        $this->warningEngine->revokeWarning($warningId, $userId);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.warnings');
    }
}
