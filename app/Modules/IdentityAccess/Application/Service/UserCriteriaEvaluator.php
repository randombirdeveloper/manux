<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Domain\Entities\User;

final class UserCriteriaEvaluator
{
    public function matches(User $user, array $criteria, array $context = []): bool
    {
        $now = isset($context['now']) && is_int($context['now']) ? $context['now'] : time();
        $warningPoints = isset($context['warning_points']) ? (int)$context['warning_points'] : 0;

        if (isset($criteria['min_posts']) && (int)($user->post_count ?? 0) < (int)$criteria['min_posts']) {
            return false;
        }
        if (isset($criteria['max_posts']) && (int)($user->post_count ?? 0) > (int)$criteria['max_posts']) {
            return false;
        }
        if (isset($criteria['min_reputation']) && $user->reputation < (int)$criteria['min_reputation']) {
            return false;
        }
        if (isset($criteria['max_warning_points']) && $warningPoints > (int)$criteria['max_warning_points']) {
            return false;
        }
        if (!empty($criteria['require_email_verified']) && !$user->isEmailVerified()) {
            return false;
        }
        if (!empty($criteria['require_two_factor']) && empty($user->two_factor_secret)) {
            return false;
        }
        if (!empty($criteria['has_avatar']) && empty($user->avatar)) {
            return false;
        }

        if (isset($criteria['min_days_registered'])) {
            $createdTs = $user->created_at !== '' ? strtotime($user->created_at) : false;
            if ($createdTs === false) {
                return false;
            }
            $days = (int)floor(max(0, $now - $createdTs) / 86400);
            if ($days < (int)$criteria['min_days_registered']) {
                return false;
            }
        }

        if (!empty($criteria['primary_role_in']) && is_array($criteria['primary_role_in'])) {
            $allowedPrimary = array_map('intval', $criteria['primary_role_in']);
            if (!in_array($user->role_id, $allowedPrimary, true)) {
                return false;
            }
        }

        if (!empty($criteria['secondary_role_in']) && is_array($criteria['secondary_role_in'])) {
            $requiredSecondary = array_map('intval', $criteria['secondary_role_in']);
            if (empty(array_intersect($user->getSecondaryRoleIds(), $requiredSecondary))) {
                return false;
            }
        }

        if (!empty($criteria['exclude_role_in']) && is_array($criteria['exclude_role_in'])) {
            $excluded = array_map('intval', $criteria['exclude_role_in']);
            if (!empty(array_intersect($user->getEffectiveRoleIds(), $excluded))) {
                return false;
            }
        }

        return true;
    }

    public function filterMatchingItems(User $user, array $items, array $context = []): array
    {
        return array_values(array_filter($items, function (mixed $item) use ($user, $context): bool {
            if (!is_array($item)) {
                return false;
            }
            $criteria = is_array($item['criteria'] ?? null) ? $item['criteria'] : [];
            return $this->matches($user, $criteria, $context);
        }));
    }
}
