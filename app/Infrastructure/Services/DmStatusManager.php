<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use Throwable;

final class DmStatusManager
{
    public function deleteMessage(EntityStoreInterface $em, ?RealtimeStreamProviderInterface $stream, int $messageId, int $userId): bool
    {
        if ($messageId <= 0 || $userId <= 0) {
            return false;
        }

        try {
            $msg = $em->find(DmMessage::class, $messageId);
            if (!$msg instanceof DmMessage) {
                return false;
            }

            if ((int)$msg->sender_id !== $userId) {
                $user = $em->find(User::class, $userId);
                $roleId = $user instanceof User ? (int)$user->role_id : 0;
                if ($roleId !== Role::ROLE_SUPER_ADMIN && $roleId !== Role::ROLE_ADMIN && $roleId !== Role::ROLE_MODERATOR) {
                    return false;
                }
            }

            $msg->deleted = 1;
            $msg->deleted_at = date('Y-m-d H:i:s');
            $msg->deleted_by = $userId;
            $em->save($msg);

            if ($stream !== null) {
                $stream->broadcastEvent("dm_{$msg->conversation_id}", 'dm_message_deleted', [
                    'message_id' => $messageId,
                    'conversation_id' => (int)$msg->conversation_id,
                    'deleted' => true,
                ]);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function setTyping(EntityStoreInterface $em, ?RealtimeStreamProviderInterface $stream, int $conversationId, int $userId, bool $isTyping): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        try {
            $isParticipant = $em->exists(DmParticipant::class, [
                'conversation_id' => $conversationId,
                'user_id' => $userId,
            ]);
            if (!$isParticipant) {
                return false;
            }

            $now = date('Y-m-d H:i:s');
            $em->updateWhere(
                DmParticipant::class,
                [
                    'is_typing' => $isTyping ? 1 : 0,
                    'last_typing_at' => $isTyping ? $now : null,
                ],
                [
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                ]
            );

            if ($stream !== null) {
                $stream->broadcastEvent("dm_{$conversationId}", 'dm_typing', [
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                    'is_typing' => $isTyping,
                ]);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function markSeen(EntityStoreInterface $em, ?RealtimeStreamProviderInterface $stream, int $conversationId, int $userId, int $lastSeenMessageId): bool
    {
        if ($conversationId <= 0 || $userId <= 0 || $lastSeenMessageId <= 0) {
            return false;
        }

        try {
            $isParticipant = $em->exists(DmParticipant::class, [
                'conversation_id' => $conversationId,
                'user_id' => $userId,
            ]);
            if (!$isParticipant) {
                return false;
            }

            $em->updateWhere(
                DmParticipant::class,
                ['last_seen_message_id' => $lastSeenMessageId],
                [
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                ]
            );

            $em->updateWhere(
                DmMessage::class,
                ['is_read' => 1],
                [
                    'conversation_id' => $conversationId,
                    'sender_id' => ['!=', $userId],
                    'id' => ['<=', $lastSeenMessageId],
                ]
            );

            if ($stream !== null) {
                $stream->broadcastEvent("dm_{$conversationId}", 'dm_seen', [
                    'conversation_id' => $conversationId,
                    'user_id' => $userId,
                    'last_seen_message_id' => $lastSeenMessageId,
                ]);
            }

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public function getConversationStatus(EntityStoreInterface $em, int $conversationId, int $userId): array
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return [
                'is_typing' => false,
                'typing_user_id' => null,
                'other_last_seen_message_id' => 0,
            ];
        }

        try {
            $parts = $em->findBy(
                DmParticipant::class,
                [
                    'conversation_id' => $conversationId,
                    'user_id' => ['!=', $userId],
                ],
                [],
                1
            );

            if (empty($parts)) {
                return [
                    'is_typing' => false,
                    'typing_user_id' => null,
                    'other_last_seen_message_id' => 0,
                ];
            }

            $other = $parts[0];
            $isTyping = (int)($other->is_typing ?? 0) === 1;
            if ($isTyping && !empty($other->last_typing_at)) {
                $lastTime = strtotime((string)$other->last_typing_at);
                if ($lastTime < (time() - 8)) {
                    $isTyping = false;
                }
            }

            return [
                'is_typing' => $isTyping,
                'typing_user_id' => $isTyping ? (int)$other->user_id : null,
                'other_last_seen_message_id' => (int)($other->last_seen_message_id ?? 0),
            ];
        } catch (Throwable) {
            return [
                'is_typing' => false,
                'typing_user_id' => null,
                'other_last_seen_message_id' => 0,
            ];
        }
    }
}
