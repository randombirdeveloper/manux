<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Contracts\ContentAccessConstraintInterface;
use App\Domain\Entities\ThreadAdultContent;
use App\Domain\Entities\User;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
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
            return 'plugin_disabled';
        }

        if ($userId <= 0) {
            return 'guest';
        }

        $user = $this->users->find($userId);
        if (!$user instanceof User) {
            return 'guest';
        }

        if ($user->birthday === null || trim($user->birthday) === '') {
            return 'birthday_missing';
        }

        try {
            $birthDate = new DateTime(trim($user->birthday));
            $today = new DateTime('today');

            if ($birthDate > $today) {
                return 'invalid_birthday';
            }

            $age = $today->diff($birthDate)->y;
            if ($age < 18) {
                return 'underage';
            }
        } catch (Throwable) {
            return 'invalid_birthday';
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

        return function_exists('__') ? __('adult_content.content_hidden') : 'Adult content (+18)';
    }

    public function markThreadAdult(int $threadId, bool $isAdult, ?int $markedBy = null): void
    {
        if ($threadId <= 0) {
            return;
        }

        $this->adultRepo->setAdult($threadId, $isAdult, $markedBy);
    }
}
