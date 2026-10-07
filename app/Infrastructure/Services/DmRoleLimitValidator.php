<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Domain\Enums\SystemCapability;

final class DmRoleLimitValidator
{
    public function __construct(
        private readonly ?PrincipalAuthorizationInterface $auth = null
    ) {
    }

    public function validateLimits(EntityStoreInterface $em, int $senderId, int $conversationId): ?string
    {
        if ($senderId <= 0) {
            return null;
        }

        $auth = $this->auth ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
        if ($auth !== null && ($auth->hasCapability($senderId, SystemCapability::ROOT) || $auth->hasCapability($senderId, SystemCapability::ADMIN_ACCESS))) {
            return null;
        }

        $user = $em->find(User::class, $senderId);
        if (!$user instanceof User) {
            return null;
        }

        $roleId = (int)($user->role_id ?? 0);
        $role = $em->find(Role::class, $roleId);
        if (!$role instanceof Role) {
            return null;
        }

        if ($conversationId <= 0) {
            $maxConvs = (int)($role->max_dm_conversations ?? 20);
            if ($maxConvs > 0) {
                $activeConvs = $em->count(DmParticipant::class, ['user_id' => $senderId]);
                if ($activeConvs >= $maxConvs) {
                    return 'messages.dm_limit_conversations_exceeded';
                }
            }
        }

        $maxMsgs = (int)($role->max_dm_messages ?? 100);
        if ($maxMsgs > 0) {
            $sentMsgs = $em->count(DmMessage::class, ['sender_id' => $senderId]);
            if ($sentMsgs >= $maxMsgs) {
                return 'messages.dm_limit_messages_exceeded';
            }
        }

        return null;
    }
}
