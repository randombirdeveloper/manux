<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Database\EntityManager;
use App\Database\Query\QueryBuilder;

final class InboundEmailTokenManager
{
    private EntityManager $entityManager;

    public function __construct(
        ?EntityManager $entityManager = null
    ) {
        $this->entityManager = $entityManager ?? (
            function_exists('app') && app()->has(EntityManager::class)
                ? app(EntityManager::class)
                : new EntityManager()
        );
    }

    public function generateReplyAddress(int $userId, int $threadId, string $tenantId = 'default', ?int $postId = null, int $ttlDays = 30): string
    {
        $token = $this->createToken($userId, $threadId, $tenantId, $postId, $ttlDays);
        $domain = (string)Config::get('mail.inbound_domain', Config::get('app.domain', 'forum.local'));
        return 'reply+' . $token . '@' . $domain;
    }

    public function createToken(int $userId, int $threadId, string $tenantId = 'default', ?int $postId = null, int $ttlDays = 30): string
    {
        $token = bin2hex(random_bytes(24));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + ($ttlDays * 86400));
        $createdAt = date('Y-m-d H:i:s');

        (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_reply_tokens')->insert([
            'tenant_id' => $tenantId,
            'token_hash' => $tokenHash,
            'user_id' => $userId,
            'thread_id' => $threadId,
            'post_id' => $postId,
            'expires_at' => $expiresAt,
            'created_at' => $createdAt,
        ]);

        return $token;
    }

    public function validateToken(string $token, string $tenantId = 'default'): ?array
    {
        $tokenHash = hash('sha256', $token);
        $now = date('Y-m-d H:i:s');

        $row = (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_reply_tokens')
            ->where('tenant_id', '=', $tenantId)
            ->where('token_hash', '=', $tokenHash)
            ->whereNull('used_at')
            ->where('expires_at', '>', $now)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function markUsed(int $tokenId): void
    {
        (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_reply_tokens')
            ->where('id', '=', $tokenId)
            ->update(['used_at' => date('Y-m-d H:i:s')]);
    }

    public function revokeUserTokens(int $userId, string $tenantId = 'default'): void
    {
        (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_reply_tokens')
            ->where('tenant_id', '=', $tenantId)
            ->where('user_id', '=', $userId)
            ->whereNull('used_at')
            ->update(['used_at' => date('Y-m-d H:i:s')]);
    }

    public function isMessageProcessed(string $messageId, string $tenantId = 'default'): bool
    {
        $messageHash = hash('sha256', $messageId);

        $row = (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_email_idempotency')
            ->where('tenant_id', '=', $tenantId)
            ->where('message_id_hash', '=', $messageHash)
            ->first();

        return $row !== null;
    }

    public function recordMessageProcessed(string $messageId, string $status, ?int $postId = null, ?string $errorCode = null, string $tenantId = 'default'): void
    {
        $messageHash = hash('sha256', $messageId);

        (new QueryBuilder($this->entityManager->getConnection()))->table('inbound_email_idempotency')->insert([
            'tenant_id' => $tenantId,
            'message_id_hash' => $messageHash,
            'status' => $status,
            'post_id' => $postId,
            'error_code' => $errorCode,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
