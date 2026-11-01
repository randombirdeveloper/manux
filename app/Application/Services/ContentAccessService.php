<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Domain\Entities\User;
use App\Domain\Enums\RestrictionReason;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use DateTime;
use Throwable;

final class ContentAccessService implements ContentAccessConstraintInterface
{
    public function __construct(
        private readonly ThreadAdultContentRepositoryInterface $adultRepo,
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function isThreadAdult(int $threadId): bool
    {
        if ($threadId <= 0) {
            return false;
        }

        return $this->adultRepo->isAdult($threadId);
    }

    public function canAccessThread(int $userId, int $threadId): bool
    {
        return $this->getAccessDenialReason($userId, $threadId) === null;
    }

    public function getAccessDenialReason(int $userId, int $threadId): ?string
    {
        if ($threadId <= 0) {
            return null;
        }

        if (!$this->isThreadAdult($threadId)) {
            return null;
        }

        $isGuardActive = (bool)\App\Events\Hook::applyFilters('content_access.guard_active', false, ['thread_id' => $threadId]);
        if (!$isGuardActive) {
            return RestrictionReason::PLUGIN_DISABLED->value;
        }

        if ($userId <= 0) {
            return RestrictionReason::GUEST->value;
        }

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return RestrictionReason::GUEST->value;
        }

        if ($user->birthday === null || trim($user->birthday) === '') {
            return RestrictionReason::BIRTHDAY_MISSING->value;
        }

        try {
            $birthDate = new DateTime(trim($user->birthday));
            $today = new DateTime('today');

            if ($birthDate > $today) {
                return RestrictionReason::INVALID_BIRTHDAY->value;
            }

            $age = $today->diff($birthDate)->y;
            if ($age < 18) {
                return RestrictionReason::UNDERAGE->value;
            }
        } catch (Throwable) {
            return RestrictionReason::INVALID_BIRTHDAY->value;
        }

        return null;
    }

    public function maskAdultExcerpt(string $excerpt, int $threadId, int $userId): string
    {
        if (!$this->isThreadAdult($threadId)) {
            return $excerpt;
        }

        if ($this->canAccessThread($userId, $threadId)) {
            return $excerpt;
        }

        return __('adult_content.content_hidden');
    }

    public function markThreadAdult(int $threadId, bool $isAdult, ?int $markedBy = null): void
    {
        if ($threadId <= 0) {
            return;
        }

        $this->adultRepo->setAdult($threadId, $isAdult, $markedBy);
    }
}
