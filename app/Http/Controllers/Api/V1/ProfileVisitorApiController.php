<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ServerRequestInterface;

class ProfileVisitorApiController extends ApiController
{
    private ProfileVisitorRepositoryInterface $visitors;
    private UserPrivacySettingRepositoryInterface $privacySettings;
    private UserFriendshipRepositoryInterface $friendships;
    private SettingsRepositoryInterface $settings;
    private Translator $translator;

    public function __construct(
        ?ProfileVisitorRepositoryInterface $visitors = null,
        ?UserPrivacySettingRepositoryInterface $privacySettings = null,
        ?UserFriendshipRepositoryInterface $friendships = null,
        ?SettingsRepositoryInterface $settings = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->visitors = $visitors ?? $this->resolveService(ProfileVisitorRepositoryInterface::class);
        $this->privacySettings = $privacySettings ?? $this->resolveService(UserPrivacySettingRepositoryInterface::class);
        $this->friendships = $friendships ?? $this->resolveService(UserFriendshipRepositoryInterface::class);
        $this->settings = $settings ?? $this->resolveService(SettingsRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
    }

    public function visitors(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $currentUserId = $this->currentUserId($request);
        $targetId = (int)$id;

        $privacy = $this->privacySettings->getByUserId($targetId);
        $isSelf = $currentUserId > 0 && $currentUserId === $targetId;
        $isFriend = false;
        if ($currentUserId > 0) {
            $isFriend = (bool)\App\Events\Hook::applyFilters('user.relationship.are_friends', false, [
                'user_id' => $currentUserId,
                'target_user_id' => $targetId,
                'friendships' => $this->friendships,
            ]);
        }
        $hasBypassPermission = false;
        $auth = $currentUserId > 0 ? $this->resolveOptionalService(\App\Application\Contracts\PrincipalAuthorizationInterface::class) : null;
        if ($auth instanceof \App\Application\Contracts\PrincipalAuthorizationInterface) {
            $hasBypassPermission = $auth->allows($currentUserId, \App\Domain\Enums\SystemCapability::PROFILES_VIEW_PRIVATE) || $auth->roleId($currentUserId) === 1 || $currentUserId === 1;
        }

        if (!$privacy->canViewProfile($isFriend, $isSelf, $hasBypassPermission) || (!$isSelf && (int)$privacy->show_profile_visitors === 0)) {
            return $this->jsonResponse([
                'count' => 0,
                'visitors' => [],
            ]);
        }

        $limitSetting = (int)($this->settings->findByKey('profile_visitor_limit')?->value_text ?? 20);
        $safeLimit = max(1, min($limitSetting, 100));

        $items = $this->visitors->getRecentVisitors($targetId, $safeLimit);
        $count = $this->visitors->getVisitorCount($targetId);

        return $this->jsonResponse([
            'count' => $count,
            'visitors' => $items,
        ]);
    }
}
