<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\UserBlock;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Enums\TenantMembershipStatus;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;

final class DmAccessValidator
{
    public function isParticipant(EntityStoreInterface $em, int $conversationId, int $userId): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        return $em->exists(DmParticipant::class, [
            'conversation_id' => $conversationId,
            'user_id' => $userId,
        ]);
    }

    public function isBlockedBetween(EntityStoreInterface $em, int $userId1, int $userId2): bool
    {
        if ($userId1 <= 0 || $userId2 <= 0) {
            return false;
        }

        return $em->exists(UserBlock::class, [
            'blocker_id' => $userId1,
            'blocked_id' => $userId2,
        ]) || $em->exists(UserBlock::class, [
            'blocker_id' => $userId2,
            'blocked_id' => $userId1,
        ]);
    }

    public function isTenantAllowed(EntityStoreInterface $em, int $conversationId, int $tenantId): bool
    {
        if ($conversationId <= 0) {
            return false;
        }

        $conv = $em->find(DmConversation::class, $conversationId);
        if (!$conv instanceof DmConversation) {
            return false;
        }

        $convTenant = (int)($conv->tenant_id ?? 0);
        if ($tenantId <= 0) {
            return $convTenant === 0;
        }

        return $convTenant === $tenantId;
    }

    public function isUserInTenant(EntityStoreInterface $em, int $userId, int $tenantId): bool
    {
        if ($tenantId <= 0 || $userId <= 0) {
            return true;
        }

        if ($em->count(TenantMembership::class, ['tenant_id' => $tenantId]) === 0) {
            return true;
        }

        return $em->exists(TenantMembership::class, [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'status' => TenantMembershipStatus::ACTIVE->value,
        ]);
    }

    public function isDmAllowedByPrivacy(int $senderId, int $recipientId): bool
    {
        if ($senderId === $recipientId) {
            return true;
        }

        if (!function_exists('app')) {
            return true;
        }

        $privacyRepo = app()->has(UserPrivacySettingRepositoryInterface::class)
            ? app(UserPrivacySettingRepositoryInterface::class)
            : null;

        if ($privacyRepo === null) {
            return true;
        }

        $privacy = $privacyRepo->getByUserId($recipientId);
        if ($privacy->dm_privacy === UserPrivacySetting::PRIVACY_NOBODY) {
            return false;
        }

        if ($privacy->dm_privacy === UserPrivacySetting::PRIVACY_FRIENDS) {
            $friendRepo = app()->has(UserFriendshipRepositoryInterface::class)
                ? app(UserFriendshipRepositoryInterface::class)
                : null;
            if ($friendRepo === null) {
                return false;
            }
            return $friendRepo->areFriends($senderId, $recipientId);
        }

        return true;
    }
}
