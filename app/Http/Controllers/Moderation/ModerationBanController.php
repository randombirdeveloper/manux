<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Application\Moderation\BanEnforcementService;
use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBan;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\ModerationResponder;
use App\I18n\Translator;

final class ModerationBanController extends AbstractModerationController
{
    public function __construct(
        ModerationResponder $responder,
        Translator $translator,
        private readonly ModerationPermissionService $permissions,
        private readonly BanEnforcementService $bans,
        private readonly ?UserBanRepositoryInterface $banRepository = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $allowedCategoryIds = $this->permissions->getModeratedCategoryIds($userId);
        $allCategories = $this->categories?->findAll() ?? [];
        $moderatedCategories = array_filter($allCategories, static fn (Category $c): bool => in_array((int)$c->id, $allowedCategoryIds, true));

        $activeBans = $this->banRepository?->findAllActive(100) ?? [];

        return $this->render('moderation/bans/index', [
            'activeRoute' => 'moderation.bans',
            'pageTitle' => $this->trans('moderation.bans'),
            'bans' => $activeBans,
            'categories' => $moderatedCategories,
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $body = $this->getRequestBody($request);

        $targetUserId = (int)($body['target_user_id'] ?? 0);
        $scope = ($body['scope'] ?? 'site') === 'category' ? 'category' : 'site';
        $categoryId = isset($body['category_id']) && (int)$body['category_id'] > 0 ? (int)$body['category_id'] : null;
        $reason = trim((string)($body['reason'] ?? ''));
        $durationDays = isset($body['duration_days']) && (int)$body['duration_days'] > 0 ? (int)$body['duration_days'] : null;
        $time = $durationDays !== null ? strtotime("+{$durationDays} days") : false;
        $expiresAt = ($time !== false) ? date('Y-m-d H:i:s', $time) : null;

        $targetUser = $this->users?->find($targetUserId);
        if (!$targetUser instanceof User) {
            $this->flashError($this->trans('messages.not_found'));
            return $this->redirectRoute('moderation.bans');
        }

        if ($this->permissions->isTargetProtected($targetUserId) && !$this->permissions->isSuperAdmin($userId)) {
            $this->flashError($this->trans('moderation.cannot_penalize_staff'));
            return $this->redirectRoute('moderation.bans');
        }

        if ($reason === '') {
            $this->flashError($this->trans('validation.required', ['attribute' => 'reason']));
            return $this->redirectRoute('moderation.bans');
        }

        if ($scope === 'site') {
            if (!$this->permissions->canBanUser($userId, $targetUserId, 'site')) {
                $this->flashError($this->trans('moderation.access_denied'));
                return $this->redirectRoute('moderation.bans');
            }
            $this->bans->banUser($userId, $targetUserId, 'site', $reason, $expiresAt);
        } else {
            if ($categoryId === null || !$this->permissions->canBanUser($userId, $targetUserId, 'category', $categoryId)) {
                $this->flashError($this->trans('moderation.access_denied'));
                return $this->redirectRoute('moderation.bans');
            }
            $this->bans->banUser($userId, $targetUserId, 'category', $reason, $expiresAt, $categoryId);
        }

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.bans');
    }

    public function revoke(Psr7Request $request): Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $banId = (int)$this->getRouteParam($request, 'id', 0);

        $body = $this->getRequestBody($request);
        $reason = trim((string)($body['reason'] ?? $this->trans('moderation.revoked')));

        $this->bans->revokeBan($banId, $userId, $reason);

        $this->flashSuccess($this->trans('moderation.action_success'));
        return $this->redirectRoute('moderation.bans');
    }
}
