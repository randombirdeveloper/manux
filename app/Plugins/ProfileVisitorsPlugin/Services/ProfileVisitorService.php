<?php

declare(strict_types=1);

namespace App\Plugins\ProfileVisitorsPlugin\Services;

use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Settings\SettingsSchemaManager;

final class ProfileVisitorService
{
    public const int DEFAULT_LIMIT = 20;
    public const int MIN_LIMIT = 1;
    public const int MAX_LIMIT = 100;

    public function __construct(
        private readonly ProfileVisitorRepositoryInterface $visitorRepo,
        private readonly ?UserPrivacySettingRepositoryInterface $privacyRepo = null,
        private readonly ?SettingsSchemaManager $settings = null
    ) {
    }

    public function recordVisit(int $profileUserId, int $visitorUserId, bool $isAccessGranted = true): void
    {
        if (!$isAccessGranted) {
            return;
        }

        if ($profileUserId <= 0 || $visitorUserId <= 0 || $profileUserId === $visitorUserId) {
            return;
        }

        if ($this->privacyRepo !== null) {
            $privacy = $this->privacyRepo->getByUserId($profileUserId);
            if ((int)$privacy->show_profile_visitors === 0) {
                return;
            }
        }

        $this->visitorRepo->recordVisit($profileUserId, $visitorUserId);
    }

    public function getVisitors(int $profileUserId): array
    {
        if ($profileUserId <= 0) {
            return [];
        }

        if ($this->privacyRepo !== null) {
            $privacy = $this->privacyRepo->getByUserId($profileUserId);
            if ((int)$privacy->show_profile_visitors === 0) {
                return [];
            }
        }

        $limit = $this->getVisitorLimit();
        return $this->visitorRepo->getRecentVisitors($profileUserId, $limit);
    }

    public function getVisitorLimit(): int
    {
        $limit = self::DEFAULT_LIMIT;
        if ($this->settings !== null) {
            $val = $this->settings->getSetting('profile_visitor_limit', self::DEFAULT_LIMIT);
            if (is_numeric($val)) {
                $limit = (int)$val;
            }
        }

        return max(self::MIN_LIMIT, min($limit, self::MAX_LIMIT));
    }
}
