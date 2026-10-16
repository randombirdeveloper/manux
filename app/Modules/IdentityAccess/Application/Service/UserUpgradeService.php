<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Security\AuditLoggerInterface;
use InvalidArgumentException;
use Throwable;

final class UserUpgradeService
{
    private array $plans = [];
    private array $subscriptions = [];

    public function __construct(
        private readonly ?UserRepositoryInterface $users = null,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function registerPlan(
        string $planKey,
        string $title,
        int $priceCents,
        string $currency,
        int $durationDays,
        int $targetRoleId,
        bool $isActive = true,
        string $tenantId = 'default'
    ): void {
        if ($planKey === '' || $durationDays <= 0 || $targetRoleId <= 0) {
            throw new InvalidArgumentException('Invalid user upgrade plan configuration.');
        }

        $plan = [
            'plan_key' => $planKey,
            'title' => $title,
            'price_cents' => max(0, $priceCents),
            'currency' => strtoupper(trim($currency)),
            'duration_days' => $durationDays,
            'target_role_id' => $targetRoleId,
            'is_active' => $isActive,
        ];
        $this->plans[$planKey] = $plan;

        if ($this->entityStore !== null) {
            try {
                $existing = $this->entityStore->query('user_upgrade_plans')
                    ->where('plan_key', $planKey)->where('tenant_id', $tenantId)->first();
                $payload = [
                    'plan_key' => $planKey,
                    'title' => $title,
                    'price_cents' => $plan['price_cents'],
                    'currency' => $plan['currency'],
                    'duration_days' => $durationDays,
                    'target_role_id' => $targetRoleId,
                    'is_active' => $isActive ? 1 : 0,
                    'tenant_id' => $tenantId,
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ];
                $writeQb = $this->entityStore->query('user_upgrade_plans');
                if ($writeQb instanceof \App\Database\Query\QueryBuilder) {
                    if ($existing !== null) {
                        $writeQb->where('plan_key', $planKey)->where('tenant_id', $tenantId)->update($payload);
                    } else {
                        $writeQb->insert($payload);
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    public function purchaseUpgrade(
        User $user,
        string $planKey,
        string $paymentReference,
        ?int $nowTimestamp = null,
        string $tenantId = 'default'
    ): array {
        foreach ($this->subscriptions as $existingSub) {
            if ($existingSub['payment_reference'] === $paymentReference && $paymentReference !== '') {
                return $existingSub;
            }
        }

        $plan = $this->plans[$planKey] ?? null;
        if ($plan === null || empty($plan['is_active'])) {
            throw new InvalidArgumentException("Active user upgrade plan '{$planKey}' was not found.");
        }

        $now = $nowTimestamp ?? time();
        $targetRoleId = (int)$plan['target_role_id'];
        $expiresTs = $now + ((int)$plan['duration_days'] * 86400);

        $user->addSecondaryRoleId($targetRoleId);
        $user->updated_at = gmdate('Y-m-d H:i:s', $now);
        $this->users?->save($user);

        $subscription = [
            'user_id' => (int)($user->id ?? 0),
            'plan_key' => $planKey,
            'target_role_id' => $targetRoleId,
            'status' => 'active',
            'payment_reference' => $paymentReference,
            'starts_at' => gmdate('Y-m-d H:i:s', $now),
            'expires_at' => gmdate('Y-m-d H:i:s', $expiresTs),
            'expires_ts' => $expiresTs,
        ];

        $this->subscriptions[] = $subscription;

        if ($this->entityStore !== null) {
            try {
                $subQb = $this->entityStore->query('user_upgrade_subscriptions');
                if ($subQb instanceof \App\Database\Query\QueryBuilder) {
                    $subQb->insert([
                        'user_id' => $subscription['user_id'],
                        'plan_key' => $planKey,
                        'target_role_id' => $targetRoleId,
                        'status' => 'active',
                        'payment_reference' => $paymentReference,
                        'starts_at' => $subscription['starts_at'],
                        'expires_at' => $subscription['expires_at'],
                        'tenant_id' => $tenantId,
                        'created_at' => $subscription['starts_at'],
                    ]);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $this->audit?->log('commerce.user_upgrade_purchased', (int)($user->id ?? 0), $subscription);

        return $subscription;
    }

    public function cancelSubscription(User $user, string $paymentReference, ?int $nowTimestamp = null): bool
    {
        $now = $nowTimestamp ?? time();
        foreach ($this->subscriptions as &$sub) {
            if ($sub['payment_reference'] === $paymentReference && $sub['status'] === 'active') {
                $sub['status'] = 'cancelled';
                $user->removeSecondaryRoleId((int)$sub['target_role_id']);
                $user->updated_at = gmdate('Y-m-d H:i:s', $now);
                $this->users?->save($user);
                $this->audit?->log('commerce.user_upgrade_cancelled', (int)($user->id ?? 0), $sub);
                unset($sub);
                return true;
            }
        }
        unset($sub);
        return false;
    }

    public function expireDueSubscriptions(array $usersById, ?int $nowTimestamp = null): array
    {
        $now = $nowTimestamp ?? time();
        $expiredRecords = [];

        foreach ($this->subscriptions as &$sub) {
            if ($sub['status'] !== 'active' || (int)$sub['expires_ts'] > $now) {
                continue;
            }

            $sub['status'] = 'expired';
            $uid = (int)$sub['user_id'];
            $roleId = (int)$sub['target_role_id'];
            $user = $usersById[$uid] ?? null;

            if ($user instanceof User) {
                $user->removeSecondaryRoleId($roleId);
                $user->updated_at = gmdate('Y-m-d H:i:s', $now);
                $this->users?->save($user);
            }

            $expiredRecords[] = $sub;
            $this->audit?->log('commerce.user_upgrade_expired', $uid, $sub);
        }
        unset($sub);

        return $expiredRecords;
    }
}
