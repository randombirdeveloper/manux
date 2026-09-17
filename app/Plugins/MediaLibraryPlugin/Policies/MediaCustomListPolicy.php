<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Policies;

use App\Domain\Entities\User;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;

class MediaCustomListPolicy
{
    private MediaPolicyService $policyService;

    public function __construct(?MediaPolicyService $policyService = null)
    {
        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function view(User $user, MediaCustomList $list): bool
    {
        return $this->policyService->canViewCustomList((int)$user->id, (int)$user->role_id, $list);
    }

    public function update(User $user, MediaCustomList $list): bool
    {
        return $this->policyService->canManageCustomList((int)$user->id, (int)$user->role_id, $list);
    }

    public function delete(User $user, MediaCustomList $list): bool
    {
        return $this->policyService->canManageCustomList((int)$user->id, (int)$user->role_id, $list);
    }
}
