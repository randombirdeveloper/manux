<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Policies;

use App\Domain\Entities\User;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;

class MediaEntryPolicy
{
    private MediaPolicyService $policyService;

    public function __construct(?MediaPolicyService $policyService = null)
    {
        $this->policyService = $policyService ?? new MediaPolicyService();
    }

    public function view(User $user, MediaEntry $entry): bool
    {
        return $this->policyService->canViewEntry((int)$user->id, (int)$user->role_id, $entry);
    }

    public function update(User $user, MediaEntry $entry): bool
    {
        return $this->policyService->canManageEntry((int)$user->id, (int)$user->role_id, $entry);
    }

    public function delete(User $user, MediaEntry $entry): bool
    {
        return $this->policyService->canManageEntry((int)$user->id, (int)$user->role_id, $entry);
    }
}
