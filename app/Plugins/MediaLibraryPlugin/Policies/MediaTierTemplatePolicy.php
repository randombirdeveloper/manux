<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Policies;

use App\Domain\Entities\User;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;

class MediaTierTemplatePolicy
{
    private MediaPolicyService $policyService;

    public function __construct(?MediaPolicyService $policyService = null)
    {
        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function view(User $user, MediaTierTemplate $template): bool
    {
        return $this->policyService->canViewTierTemplate((int)$user->id, (int)$user->role_id, $template);
    }

    public function update(User $user, MediaTierTemplate $template): bool
    {
        return $this->policyService->canManageTierTemplate((int)$user->id, (int)$user->role_id, $template);
    }

    public function delete(User $user, MediaTierTemplate $template): bool
    {
        return $this->policyService->canManageTierTemplate((int)$user->id, (int)$user->role_id, $template);
    }

    public function review(User $user): bool
    {
        return $this->policyService->canReviewTierTemplate((int)$user->id, (int)$user->role_id);
    }
}
