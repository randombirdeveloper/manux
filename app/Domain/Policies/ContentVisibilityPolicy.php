<?php

declare(strict_types=1);

namespace App\Domain\Policies;

use App\Application\Contracts\VisibilityPolicyInterface;
use App\Domain\Enums\UserRole;

class ContentVisibilityPolicy implements VisibilityPolicyInterface
{
    public function canView(
        int $userId,
        int $userRoleId,
        string $contentType,
        int $contentId,
        string $tenantId = 'default',
        array $context = []
    ): bool {
        if ($userRoleId === UserRole::BANNED->value) {
            return false;
        }

        $itemTenant = (string)($context['tenant_id'] ?? 'default');
        if ($itemTenant !== $tenantId) {
            return false;
        }

        if (!empty($context['is_deleted'])) {
            return $userRoleId === UserRole::SUPER_ADMIN->value || $userRoleId === UserRole::ADMIN->value || $userRoleId === UserRole::MODERATOR->value;
        }

        $status = $context['status'] ?? null;
        if ($status !== null) {
            if ($contentType === 'blog') {
                if ($status !== 'published' && $status !== 2) {
                    $authorId = (int)($context['author_id'] ?? 0);
                    return $userId > 0 && ($userId === $authorId || $userRoleId <= UserRole::MODERATOR->value);
                }
            } elseif ($contentType === 'guide' || $contentType === 'knowledge') {
                if ((int)$status !== 2) {
                    $authorId = (int)($context['author_id'] ?? 0);
                    return $userId > 0 && ($userId === $authorId || $userRoleId <= UserRole::MODERATOR->value);
                }
            } elseif ($contentType === 'topic' || $contentType === 'thread') {
                if ((int)$status === 0) {
                    $authorId = (int)($context['author_id'] ?? 0);
                    return $userId > 0 && ($userId === $authorId || $userRoleId <= UserRole::MODERATOR->value);
                }
            }
        }

        if (!empty($context['blocked_user_ids']) && is_array($context['blocked_user_ids'])) {
            $authorId = (int)($context['author_id'] ?? 0);
            if ($authorId > 0 && in_array($authorId, $context['blocked_user_ids'], true)) {
                return false;
            }
        }

        return true;
    }

    public function filterBatch(
        int $userId,
        int $userRoleId,
        array $items,
        string $tenantId = 'default',
        array $globalContext = []
    ): array {
        if ($userRoleId === UserRole::BANNED->value) {
            return [];
        }

        $visibleItems = [];
        foreach ($items as $item) {
            $contentType = (string)($item['content_type'] ?? ($item['type'] ?? 'thread'));
            $contentId = (int)($item['content_id'] ?? ($item['id'] ?? 0));
            $context = array_merge($globalContext, is_array($item) ? $item : []);

            if ($this->canView($userId, $userRoleId, $contentType, $contentId, $tenantId, $context)) {
                $visibleItems[] = $item;
            }
        }

        return $visibleItems;
    }
}
