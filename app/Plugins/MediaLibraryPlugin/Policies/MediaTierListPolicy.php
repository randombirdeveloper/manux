<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Policies;

use App\Domain\Entities\User;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;

class MediaTierListPolicy
{
    private MediaPolicyService $policyService;

    public function __construct(?MediaPolicyService $policyService = null)
    {
        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function view(User $user, MediaTierList $tierList): bool
    {
        return $this->policyService->canViewTierList((int)$user->id, (int)$user->role_id, $tierList);
    }

    public function update(User $user, MediaTierList $tierList): bool
    {
        return $this->policyService->canManageTierList((int)$user->id, (int)$user->role_id, $tierList);
    }

    public function delete(User $user, MediaTierList $tierList): bool
    {
        return $this->policyService->canManageTierList((int)$user->id, (int)$user->role_id, $tierList);
    }
}
