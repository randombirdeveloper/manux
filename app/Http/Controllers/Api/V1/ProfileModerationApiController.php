<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Moderation\BanEnforcementService;
use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\User;
use App\Domain\Entities\UserBan;
use App\Domain\Repositories\RoleRepositoryInterface;
use App\Domain\Repositories\UserBanRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Moderation\Domain\Repository\WarningRepositoryInterface;
use App\Plugins\WarningSystemPlugin\Services\WarningEngine;
use App\Security\AuditLoggerInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ProfileModerationApiController extends ApiController
{
    private ModerationPermissionService $permissions;
    private BanEnforcementService $bans;
    private UserRepositoryInterface $users;
    private Translator $translator;
    private ?WarningEngine $warningEngine;
    private ?WarningRepositoryInterface $warningRepository;
    private ?UserBanRepositoryInterface $banRepository;
    private ?RoleRepositoryInterface $roles;
    private ?AuditLoggerInterface $auditLogger;

    public function __construct(
        ?ModerationPermissionService $permissions = null,
        ?BanEnforcementService $bans = null,
        ?UserRepositoryInterface $users = null,
        ?Translator $translator = null,
        ?WarningEngine $warningEngine = null,
        ?WarningRepositoryInterface $warningRepository = null,
        ?UserBanRepositoryInterface $banRepository = null,
        ?RoleRepositoryInterface $roles = null,
        ?AuditLoggerInterface $auditLogger = null
    ) {
        parent::__construct();
        $c = class_exists(\App\Core\Container::class) ? \App\Core\Container::getInstance() : null;
        $this->permissions = $permissions ?? ($c?->has(ModerationPermissionService::class) ? $c->get(ModerationPermissionService::class) : new ModerationPermissionService());
        $this->bans = $bans ?? ($c?->has(BanEnforcementService::class) ? $c->get(BanEnforcementService::class) : new BanEnforcementService());
        $this->users = $users ?? ($c?->has(UserRepositoryInterface::class) ? $c->get(UserRepositoryInterface::class) : null);
        $this->translator = $translator ?? ($c?->has(Translator::class) ? $c->get(Translator::class) : new Translator());
        $this->warningEngine = $warningEngine ?? ($c?->has(WarningEngine::class) ? $c->get(WarningEngine::class) : new WarningEngine());
        $this->warningRepository = $warningRepository ?? ($c?->has(WarningRepositoryInterface::class) ? $c->get(WarningRepositoryInterface::class) : null);
        $this->banRepository = $banRepository ?? ($c?->has(UserBanRepositoryInterface::class) ? $c->get(UserBanRepositoryInterface::class) : null);
        $this->roles = $roles ?? ($c?->has(RoleRepositoryInterface::class) ? $c->get(RoleRepositoryInterface::class) : null);
        $this->auditLogger = $auditLogger ?? ($c?->has(AuditLoggerInterface::class) ? $c->get(AuditLoggerInterface::class) : null);
    }

    public function info(ServerRequestInterface $request, int $userId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->permissions->canAccessPanel($currentUserId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        $targetUser = $this->users->find($userId);
        if (!$targetUser instanceof User) {
            return $this->jsonError('messages.not_found', 404);
        }

        $activeBan = $this->bans->getActiveSiteBan($userId);
        $warningPoints = $this->warningEngine !== null ? $this->warningEngine->getUserActiveWarningPoints($userId) : 0;
        $warnings = $this->warningRepository !== null ? $this->warningRepository->findByUser($userId) : [];
        $activeBans = $this->banRepository !== null ? $this->banRepository->findActiveBansByUser($userId) : [];

        $warningData = array_map(static fn ($w): array => [
            'id' => is_object($w) ? ($w->id ?? null) : ($w['id'] ?? null),
            'moderator_id' => (int)(is_object($w) ? ($w->moderator_id ?? 0) : ($w['moderator_id'] ?? 0)),
            'reason_id' => isset($w->reason_id) ? (int)$w->reason_id : (isset($w['reason_id']) ? (int)$w['reason_id'] : null),
            'custom_reason' => is_object($w) ? ($w->custom_reason ?? null) : ($w['custom_reason'] ?? null),
            'points' => (int)(is_object($w) ? ($w->points ?? 0) : ($w['points'] ?? 0)),
            'status' => (string)(is_object($w) ? ($w->status ?? '') : ($w['status'] ?? '')),
            'expires_at' => is_object($w) ? ($w->expires_at ?? null) : ($w['expires_at'] ?? null),
            'created_at' => (string)(is_object($w) ? ($w->created_at ?? '') : ($w['created_at'] ?? '')),
        ], $warnings);

        $banData = array_values(array_map(static fn (UserBan $b): array => [
            'id' => $b->id, 'scope' => $b->scope ?? 'site', 'category_id' => $b->category_id,
            'reason' => $b->reason ?? '', 'banned_by' => (int)($b->banned_by ?? 0),
            'expires_at' => $b->expires_at, 'created_at' => $b->created_at ?? '', 'is_active' => $b->isActive(),
        ], array_filter($activeBans, static fn ($b): bool => $b instanceof UserBan)));

        $canWarn = $this->permissions->canWarnUser($currentUserId, $userId);
        $canBan = $this->permissions->canBanUser($currentUserId, $userId, 'site');
        $canChangeRole = $this->permissions->isSuperAdmin($currentUserId)
            || (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                && app(\App\Application\Contracts\PrincipalAuthorizationInterface::class)->allows($currentUserId, \App\Domain\Enums\SystemCapability::MEMBER_EDIT_ROLE));

        return $this->jsonResponse([
            'user_id' => $userId, 'username' => $targetUser->username ?? '', 'role' => $targetUser->role ?? '',
            'role_id' => (int)($targetUser->role_id ?? 0), 'is_active' => (bool)($targetUser->is_active ?? true),
            'warning_points' => $warningPoints, 'warnings' => $warningData,
            'active_ban' => $activeBan instanceof UserBan ? [
                'id' => $activeBan->id, 'scope' => $activeBan->scope ?? 'site', 'reason' => $activeBan->reason ?? '',
                'expires_at' => $activeBan->expires_at, 'created_at' => $activeBan->created_at ?? '',
            ] : null,
            'bans' => $banData,
            'permissions' => ['can_warn' => $canWarn, 'can_ban' => $canBan, 'can_change_role' => $canChangeRole],
        ]);
    }

    public function warn(ServerRequestInterface $request, int $userId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->permissions->canWarnUser($currentUserId, $userId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        if ($this->permissions->isTargetProtected($userId) && !$this->permissions->isSuperAdmin($currentUserId)) {
            return $this->jsonError('moderation.cannot_penalize_staff', 403);
        }

        $body = $this->parseInput($request);
        $reasonId = !empty($body['reason_id']) ? (int)$body['reason_id'] : null;
        $customReason = !empty($body['custom_reason']) ? trim((string)$body['custom_reason']) : null;
        $customPoints = !empty($body['points']) ? (int)$body['points'] : null;
        $durationDays = !empty($body['duration_days']) ? (int)$body['duration_days'] : null;

        if ($reasonId === null && ($customReason === null || $customReason === '')) {
            return $this->jsonError('validation.required', 422, ['attribute' => 'reason']);
        }
        if ($this->warningEngine === null) {
            return $this->jsonError('messages.error.title', 500);
        }

        $warning = $this->warningEngine->issueWarning($userId, $currentUserId, $reasonId, $customReason, $customPoints, $durationDays);
        $newTotal = $this->warningEngine->getUserActiveWarningPoints($userId);

        return $this->jsonResponse([
            'message' => $this->translator->trans('moderation.action_success'),
            'warning_id' => $warning->id, 'total_points' => $newTotal, 'auto_banned' => $newTotal >= 100,
        ], 201);
    }

    public function ban(ServerRequestInterface $request, int $userId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $body = $this->parseInput($request);
        $scope = ($body['scope'] ?? 'site') === 'category' ? 'category' : 'site';
        $categoryId = isset($body['category_id']) && (int)$body['category_id'] > 0 ? (int)$body['category_id'] : null;
        $reason = trim((string)($body['reason'] ?? ''));
        $durationDays = isset($body['duration_days']) && (int)$body['duration_days'] > 0 ? (int)$body['duration_days'] : null;

        if ($reason === '') {
            return $this->jsonError('validation.required', 422, ['attribute' => 'reason']);
        }
        if (!$this->permissions->canBanUser($currentUserId, $userId, $scope, $categoryId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        if ($this->permissions->isTargetProtected($userId) && !$this->permissions->isSuperAdmin($currentUserId)) {
            return $this->jsonError('moderation.cannot_penalize_staff', 403);
        }
        $targetUser = $this->users->find($userId);
        if (!$targetUser instanceof User) {
            return $this->jsonError('messages.not_found', 404);
        }

        $time = $durationDays !== null ? strtotime("+{$durationDays} days") : false;
        $expiresAt = ($time !== false) ? date('Y-m-d H:i:s', $time) : null;
        $ban = $this->bans->banUser($currentUserId, $userId, $scope, $reason, $expiresAt, $categoryId);

        return $this->jsonResponse([
            'message' => $this->translator->trans('moderation.action_success'),
            'ban_id' => $ban->id, 'scope' => $ban->scope, 'expires_at' => $ban->expires_at,
        ], 201);
    }

    public function revokeBan(ServerRequestInterface $request, int $userId, int $banId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->permissions->canAccessPanel($currentUserId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }

        $body = $this->parseInput($request);
        $reason = trim((string)($body['reason'] ?? $this->translator->trans('moderation.revoked')));
        $success = $this->bans->revokeBan($banId, $currentUserId, $reason);
        if (!$success) {
            return $this->jsonError('messages.not_found', 404);
        }

        return $this->jsonResponse(['message' => $this->translator->trans('moderation.action_success')]);
    }

    public function revokeWarning(ServerRequestInterface $request, int $userId, int $warningId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->permissions->canAccessPanel($currentUserId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        if ($this->warningEngine === null) {
            return $this->jsonError('messages.error.title', 500);
        }

        $success = $this->warningEngine->revokeWarning($warningId, $currentUserId);
        if (!$success) {
            return $this->jsonError('messages.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('moderation.action_success'),
            'total_points' => $this->warningEngine->getUserActiveWarningPoints($userId),
        ]);
    }

    public function changeRole(ServerRequestInterface $request, int $userId): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $isSuperAdmin = $this->permissions->isSuperAdmin($currentUserId);
        $canChangeRole = $isSuperAdmin
            || (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                && app(\App\Application\Contracts\PrincipalAuthorizationInterface::class)->allows($currentUserId, \App\Domain\Enums\SystemCapability::MEMBER_EDIT_ROLE));

        if (!$canChangeRole || $currentUserId === $userId) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        $targetUser = $this->users->find($userId);
        if (!$targetUser instanceof User) {
            return $this->jsonError('messages.not_found', 404);
        }
        if ($this->permissions->isTargetProtected($userId) && !$isSuperAdmin) {
            return $this->jsonError('moderation.cannot_penalize_staff', 403);
        }

        $body = $this->parseInput($request);
        $newRoleId = (int)($body['role_id'] ?? 0);
        if ($newRoleId <= 0) {
            return $this->jsonError('validation.required', 422, ['attribute' => 'role_id']);
        }

        if ($this->roles !== null) {
            $role = $this->roles->find($newRoleId);
            if ($role === null) {
                return $this->jsonError('messages.not_found', 404);
            }
            $roleCode = (string)($role->code ?? $role->slug ?? '');
            if (in_array($roleCode, ['super_admin', 'admin', 'administrator'], true) && !$isSuperAdmin) {
                return $this->jsonError('moderation.access_denied', 403);
            }
        }

        $oldRoleId = (int)($targetUser->role_id ?? 0);
        $targetUser->role_id = $newRoleId;
        $targetUser->updated_at = date('Y-m-d H:i:s');
        $this->users->save($targetUser);

        if ($this->auditLogger !== null) {
            $this->auditLogger->log('user.role_changed', $currentUserId, [
                'target_user_id' => $userId, 'old_role_id' => $oldRoleId, 'new_role_id' => $newRoleId,
            ]);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('moderation.action_success'),
            'old_role_id' => $oldRoleId, 'new_role_id' => $newRoleId,
        ]);
    }

    public function roles(ServerRequestInterface $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        if (!$this->permissions->canAccessPanel($currentUserId)) {
            return $this->jsonError('moderation.access_denied', 403);
        }
        if ($this->roles === null) {
            return $this->jsonResponse(['roles' => []]);
        }

        $isSuperAdmin = $this->permissions->isSuperAdmin($currentUserId);
        $allRoles = $this->roles->findAll();
        $rolesData = [];
        foreach ($allRoles as $role) {
            $roleId = (int)$role->id;
            $code = (string)($role->code ?? $role->slug ?? '');
            $isSuperRole = $roleId === 1 || in_array($code, ['super_admin', 'admin', 'administrator'], true);
            if ($isSuperRole && !$isSuperAdmin) {
                continue;
            }
            $rolesData[] = ['id' => $roleId, 'name' => (string)($role->name ?? $role->title ?? $code), 'code' => $code];
        }

        return $this->jsonResponse(['roles' => $rolesData]);
    }

    private function parseInput(ServerRequestInterface $request): array
    {
        $body = json_decode((string)$request->getBody(), true);
        if (is_array($body)) {
            return $body;
        }
        $parsed = $request->getParsedBody();
        return is_array($parsed) ? $parsed : [];
    }
}
