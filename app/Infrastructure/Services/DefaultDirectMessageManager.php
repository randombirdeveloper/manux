<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\DmConversation;
use App\Domain\Entities\DmMessage;
use App\Domain\Entities\DmParticipant;
use App\Security\XssFilter;
use Throwable;

class DefaultDirectMessageManager implements DirectMessageManagerInterface
{
    private EntityStoreInterface $em;
    private ?RealtimeStreamProviderInterface $streamProvider;
    private DmAccessValidator $accessValidator;
    private DmConversationQueryHelper $conversationHelper;
    private DmStatusManager $statusManager;
    private DmRoleLimitValidator $roleLimitValidator;

    public function __construct(
        ?Connection $connection = null,
        ?RealtimeStreamProviderInterface $streamProvider = null,
        ?EntityStoreInterface $em = null,
        ?DmAccessValidator $accessValidator = null,
        ?DmConversationQueryHelper $conversationHelper = null,
        ?DmStatusManager $statusManager = null,
        ?DmRoleLimitValidator $roleLimitValidator = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
        $this->accessValidator = $accessValidator ?? new DmAccessValidator();
        $this->conversationHelper = $conversationHelper ?? new DmConversationQueryHelper();
        $this->statusManager = $statusManager ?? new DmStatusManager();
        $this->roleLimitValidator = $roleLimitValidator ?? new DmRoleLimitValidator();
    }

    public function getConversations(int $userId, int $limit = 20, int $tenantId = 0): array
    {
        return $this->conversationHelper->getConversations($this->em, $userId, $limit, $tenantId, $this->accessValidator);
    }

    public function getMessages(int $conversationId, int $userId, int $limit = 50, int $tenantId = 0): array
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return [];
        }

        if (!$this->isParticipant($conversationId, $userId) || !$this->isTenantAllowed($conversationId, $tenantId)) {
            return [];
        }

        try {
            $safeLimit = max(1, min(100, $limit));
            $rows = $this->em->findBy(
                DmMessage::class,
                ['conversation_id' => $conversationId],
                ['id' => 'ASC'],
                $safeLimit
            );

            $otherParts = $this->em->findBy(
                DmParticipant::class,
                ['conversation_id' => $conversationId, 'user_id' => ['!=', $userId]],
                [],
                1
            );
            $otherSeenId = !empty($otherParts) ? (int)($otherParts[0]->last_seen_message_id ?? 0) : 0;

            $messages = [];
            foreach ($rows as $row) {
                $msgId = (int)$row->id;
                $senderId = (int)$row->sender_id;
                $isMine = $senderId === $userId;
                $isDeleted = (int)($row->deleted ?? 0) === 1;

                if ($isMine) {
                    $status = ($otherSeenId >= $msgId || (int)$row->is_read === 1) ? 'read' : 'delivered';
                } else {
                    $status = (int)$row->is_read === 1 ? 'read' : 'delivered';
                }

                $messages[] = [
                    'id' => $msgId,
                    'sender_id' => $senderId,
                    'body' => $isDeleted ? (string)__('messages.dm_deleted') : (string)$row->body,
                    'created_at' => (string)$row->created_at,
                    'is_read' => (bool)$row->is_read || $status === 'read',
                    'is_mine' => $isMine,
                    'is_deleted' => $isDeleted,
                    'status' => $status,
                ];
            }

            return $messages;
        } catch (Throwable) {
            return [];
        }
    }

    public function sendMessage(int $senderId, int $recipientId, int $conversationId, string $content, int $tenantId = 0): array
    {
        $validationError = $this->validateSendMessage($senderId, $recipientId, $conversationId, $tenantId);
        if ($validationError !== null) {
            return ['error' => $validationError];
        }

        try {
            if ($conversationId <= 0 && $recipientId > 0) {
                if ($tenantId > 0 && (!$this->isUserInTenant($senderId, $tenantId) || !$this->isUserInTenant($recipientId, $tenantId))) {
                    return ['error' => 'plugins.direct_message.unauthorized'];
                }
                $conversationId = $this->conversationHelper->findOrCreateConversation($this->em, $senderId, $recipientId, $tenantId);
            }

            if ($conversationId <= 0) {
                return ['error' => 'plugins.direct_message.recipient_not_found'];
            }

            return $this->persistAndBroadcastMessage($senderId, $conversationId, $content);
        } catch (Throwable) {
            return ['error' => 'errors.internal_error'];
        }
    }

    public function markAsRead(int $conversationId, int $userId, int $tenantId = 0): bool
    {
        if ($conversationId <= 0 || $userId <= 0) {
            return false;
        }

        if (!$this->isParticipant($conversationId, $userId) || !$this->isTenantAllowed($conversationId, $tenantId)) {
            return false;
        }

        try {
            $updated = $this->em->updateWhere(
                DmMessage::class,
                ['is_read' => 1],
                [
                    'conversation_id' => $conversationId,
                    'sender_id' => ['!=', $userId],
                ]
            );
            return $updated >= 0;
        } catch (Throwable) {
            return false;
        }
    }

    public function deleteMessage(int $messageId, int $userId): bool
    {
        return $this->statusManager->deleteMessage($this->em, $this->streamProvider, $messageId, $userId);
    }

    public function setTyping(int $conversationId, int $userId, bool $isTyping = true): bool
    {
        return $this->statusManager->setTyping($this->em, $this->streamProvider, $conversationId, $userId, $isTyping);
    }

    public function markSeen(int $conversationId, int $userId, int $lastSeenMessageId): bool
    {
        return $this->statusManager->markSeen($this->em, $this->streamProvider, $conversationId, $userId, $lastSeenMessageId);
    }

    public function getConversationStatus(int $conversationId, int $userId): array
    {
        return $this->statusManager->getConversationStatus($this->em, $conversationId, $userId);
    }

    public function isParticipant(int $conversationId, int $userId): bool
    {
        return $this->accessValidator->isParticipant($this->em, $conversationId, $userId);
    }

    public function isBlockedBetween(int $userId1, int $userId2): bool
    {
        return $this->accessValidator->isBlockedBetween($this->em, $userId1, $userId2);
    }

    public function isTenantAllowed(int $conversationId, int $tenantId): bool
    {
        return $this->accessValidator->isTenantAllowed($this->em, $conversationId, $tenantId);
    }

    public function isUserInTenant(int $userId, int $tenantId): bool
    {
        return $this->accessValidator->isUserInTenant($this->em, $userId, $tenantId);
    }

    private function validateSendMessage(int $senderId, int $recipientId, int $conversationId, int $tenantId): ?string
    {
        if ($senderId <= 0) {
            return 'errors.unauthorized';
        }

        if ($senderId === $recipientId) {
            return 'plugins.direct_message.cannot_message_self';
        }

        if ($recipientId > 0 && $this->isBlockedBetween($senderId, $recipientId)) {
            return 'plugins.direct_message.user_blocked';
        }

        if ($conversationId > 0) {
            if (!$this->isParticipant($conversationId, $senderId) || !$this->isTenantAllowed($conversationId, $tenantId)) {
                return 'plugins.direct_message.unauthorized';
            }

            if ($recipientId <= 0) {
                $other = $this->conversationHelper->getOtherParticipant($this->em, $conversationId, $senderId);
                $targetId = (int)($other['id'] ?? 0);
                if ($targetId > 0 && $this->isBlockedBetween($senderId, $targetId)) {
                    return 'plugins.direct_message.user_blocked';
                }
            }
        }

        $targetRecipientId = $recipientId;
        if ($targetRecipientId <= 0 && $conversationId > 0) {
            $other = $this->conversationHelper->getOtherParticipant($this->em, $conversationId, $senderId);
            $targetRecipientId = (int)($other['id'] ?? 0);
        }

        if ($targetRecipientId > 0 && !$this->accessValidator->isDmAllowedByPrivacy($senderId, $targetRecipientId)) {
            return 'messages.dm_privacy_blocked';
        }

        return $this->roleLimitValidator->validateLimits($this->em, $senderId, $conversationId);
    }

    private function persistAndBroadcastMessage(int $senderId, int $conversationId, string $content): array
    {
        $cleanText = XssFilter::sanitize($content);
        $now = date('Y-m-d H:i:s');

        $msg = new DmMessage();
        $msg->conversation_id = $conversationId;
        $msg->sender_id = $senderId;
        $msg->body = $cleanText;
        $msg->is_read = 0;
        $msg->created_at = $now;

        $this->em->save($msg);
        $msgId = (int)($msg->id ?? 0);

        $this->em->updateWhere(DmConversation::class, ['updated_at' => $now], ['id' => $conversationId]);

        if ($this->streamProvider !== null) {
            $this->streamProvider->broadcastEvent("dm_{$conversationId}", 'new_dm', [
                'message_id' => $msgId,
                'sender_id' => $senderId,
                'conversation_id' => $conversationId,
                'body' => $cleanText,
                'created_at' => $now,
            ]);
        }

        return [
            'message_id' => $msgId,
            'conversation_id' => $conversationId,
            'body' => $cleanText,
            'created_at' => $now,
        ];
    }
}
