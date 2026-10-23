<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Application\Service;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use InvalidArgumentException;

final class ApprovalQueueService
{
    public const CONTENT_THREAD = 'thread';
    public const CONTENT_POST = 'post';
    public const CONTENT_USER = 'user';

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    private array $queue = [];

    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null
    ) {
    }

    public function enqueue(
        string $contentType,
        int $contentId,
        int $authorId,
        string $reason = 'unapproved_content',
        array $metadata = []
    ): array {
        $normType = strtolower(trim($contentType));
        if (!in_array($normType, [self::CONTENT_THREAD, self::CONTENT_POST, self::CONTENT_USER], true)) {
            throw new InvalidArgumentException("Unsupported approval queue content type: {$contentType}");
        }
        if ($contentId <= 0) {
            throw new InvalidArgumentException('Content ID must be positive.');
        }

        $key = $normType . ':' . $contentId;
        $item = [
            'queue_key' => $key,
            'content_type' => $normType,
            'content_id' => $contentId,
            'author_id' => $authorId,
            'reason' => $reason,
            'status' => self::STATUS_PENDING,
            'metadata' => $metadata,
            'created_at' => date('Y-m-d H:i:s'),
            'decided_at' => null,
            'moderator_id' => null,
        ];
        $this->queue[$key] = $item;

        return $item;
    }

    public function approve(
        string $contentType,
        int $contentId,
        int $moderatorId,
        Thread|Post|User|null $entity = null
    ): array {
        $key = strtolower(trim($contentType)) . ':' . $contentId;
        if (!isset($this->queue[$key])) {
            throw new InvalidArgumentException("Queue item '{$key}' not found.");
        }

        $now = date('Y-m-d H:i:s');
        $this->queue[$key]['status'] = self::STATUS_APPROVED;
        $this->queue[$key]['decided_at'] = $now;
        $this->queue[$key]['moderator_id'] = $moderatorId;

        if ($entity instanceof Thread) {
            $entity->deleted_at = null;
            $this->threads?->save($entity);
        } elseif ($entity instanceof Post) {
            $entity->deleted_at = null;
            $this->posts?->save($entity);
        } elseif ($entity instanceof User) {
            $entity->setStatus(UserStatus::ACTIVE);
            $this->users?->save($entity);
        }

        $this->audit?->log('moderation.approval_queue_approved', $moderatorId, $this->queue[$key]);

        return $this->queue[$key];
    }

    public function reject(
        string $contentType,
        int $contentId,
        int $moderatorId,
        Thread|Post|User|null $entity = null
    ): array {
        $key = strtolower(trim($contentType)) . ':' . $contentId;
        if (!isset($this->queue[$key])) {
            throw new InvalidArgumentException("Queue item '{$key}' not found.");
        }

        $now = date('Y-m-d H:i:s');
        $this->queue[$key]['status'] = self::STATUS_REJECTED;
        $this->queue[$key]['decided_at'] = $now;
        $this->queue[$key]['moderator_id'] = $moderatorId;

        if ($entity instanceof Thread) {
            $entity->deleted_at = $now;
            $this->threads?->save($entity);
        } elseif ($entity instanceof Post) {
            $entity->deleted_at = $now;
            $this->posts?->save($entity);
        } elseif ($entity instanceof User) {
            $entity->setStatus(UserStatus::BANNED);
            $this->users?->save($entity);
        }

        $this->audit?->log('moderation.approval_queue_rejected', $moderatorId, $this->queue[$key]);

        return $this->queue[$key];
    }

    public function bulkProcess(array $decisions, int $moderatorId): array
    {
        $approvedCount = 0;
        $rejectedCount = 0;

        foreach ($decisions as $key => $decision) {
            if (!isset($this->queue[$key]) || $this->queue[$key]['status'] !== self::STATUS_PENDING) {
                continue;
            }
            $item = $this->queue[$key];
            $act = strtolower(trim((string)$decision));
            if ($act === 'approve') {
                $this->approve($item['content_type'], $item['content_id'], $moderatorId);
                $approvedCount++;
            } elseif ($act === 'reject') {
                $this->reject($item['content_type'], $item['content_id'], $moderatorId);
                $rejectedCount++;
            }
        }

        return [
            'approved_count' => $approvedCount,
            'rejected_count' => $rejectedCount,
        ];
    }

    public function getPendingItems(?string $contentType = null): array
    {
        return array_values(array_filter($this->queue, static function (array $item) use ($contentType): bool {
            if ($item['status'] !== self::STATUS_PENDING) {
                return false;
            }
            if ($contentType !== null && $item['content_type'] !== strtolower(trim($contentType))) {
                return false;
            }
            return true;
        }));
    }
}
