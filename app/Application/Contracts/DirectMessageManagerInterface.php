<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface DirectMessageManagerInterface
{
    public function getConversations(int $userId, int $limit = 20, int $tenantId = 0): array;
    public function getMessages(int $conversationId, int $userId, int $limit = 50, int $tenantId = 0): array;
    public function sendMessage(int $senderId, int $recipientId, int $conversationId, string $content, int $tenantId = 0): array;
    public function markAsRead(int $conversationId, int $userId, int $tenantId = 0): bool;
    public function deleteMessage(int $messageId, int $userId): bool;
    public function setTyping(int $conversationId, int $userId, bool $isTyping = true): bool;
    public function markSeen(int $conversationId, int $userId, int $lastSeenMessageId): bool;
    public function getConversationStatus(int $conversationId, int $userId): array;
}
