<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\User;
use App\Domain\Entities\UserFriendship;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\NotificationRepositoryInterface;
use Psr\Http\Message\ServerRequestInterface;

class SocialApiController extends ApiController
{
    private UserFollowRepositoryInterface $follows;
    private UserFriendshipRepositoryInterface $friendships;
    private UserPrivacySettingRepositoryInterface $privacySettings;
    private UserRepositoryInterface $users;
    private Translator $translator;
    private FollowApiController $followApi;
    private FriendshipApiController $friendshipApi;
    private ProfileVisitorApiController $visitorApi;
    private ProfileMediaApiController $mediaApi;

    public function __construct(
        ?UserFollowRepositoryInterface $follows = null,
        ?UserFriendshipRepositoryInterface $friendships = null,
        ?ProfileVisitorRepositoryInterface $visitors = null,
        ?UserPrivacySettingRepositoryInterface $privacySettings = null,
        ?UserRepositoryInterface $users = null,
        ?NotificationRepositoryInterface $notifications = null,
        ?SettingsRepositoryInterface $settings = null,
        ?Translator $translator = null
    ) {
        parent::__construct();
        $this->follows = $follows ?? app(UserFollowRepositoryInterface::class);
        $this->friendships = $friendships ?? app(UserFriendshipRepositoryInterface::class);
        $this->privacySettings = $privacySettings ?? app(UserPrivacySettingRepositoryInterface::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);

        $this->followApi = new FollowApiController($this->follows, $this->users, $this->translator);
        $this->friendshipApi = new FriendshipApiController($this->friendships, $this->privacySettings, $this->users, $notifications, $this->translator);
        $this->visitorApi = new ProfileVisitorApiController($visitors, $this->privacySettings, $this->friendships, $settings, $this->translator);
        $this->mediaApi = new ProfileMediaApiController($this->users, $this->translator);
    }

    public function relationship(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $targetId = (int)$id;

        if ($targetId <= 0) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 400);
        }

        $targetUser = $this->users->find($targetId);
        if (!$targetUser instanceof User) {
            return $this->jsonError($this->translator->trans('messages.user_not_found'), 404);
        }

        if ($currentUserId === $targetId) {
            return $this->jsonResponse([
                'following' => false,
                'friendship_state' => 'unavailable',
                'request_id' => null,
            ]);
        }

        $following = $this->follows->isFollowing($currentUserId, $targetId);
        $friendshipState = 'none';
        $requestId = null;

        if ($this->friendships->areFriends($currentUserId, $targetId)) {
            $friendshipState = 'friends';
        } else {
            $outgoing = $this->friendships->findRequest($currentUserId, $targetId);
            if ($outgoing !== null && (int)$outgoing->status === UserFriendship::STATUS_PENDING) {
                $friendshipState = 'outgoing_pending';
                $requestId = (int)$outgoing->id;
            } else {
                $incoming = $this->friendships->findRequest($targetId, $currentUserId);
                if ($incoming !== null && (int)$incoming->status === UserFriendship::STATUS_PENDING) {
                    $friendshipState = 'incoming_pending';
                    $requestId = (int)$incoming->id;
                }
            }
        }

        return $this->jsonResponse([
            'following' => $following,
            'friendship_state' => $friendshipState,
            'request_id' => $requestId,
        ]);
    }

    public function follow(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->followApi->follow($request, $id);
    }
    public function unfollow(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->followApi->unfollow($request, $id);
    }
    public function followers(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->followApi->followers($request, $id);
    }
    public function following(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->followApi->following($request, $id);
    }
    public function sendFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->friendshipApi->sendFriendRequest($request, $id);
    }
    public function acceptFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->friendshipApi->acceptFriendRequest($request, $id);
    }
    public function rejectFriendRequest(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->friendshipApi->rejectFriendRequest($request, $id);
    }
    public function removeFriend(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->friendshipApi->removeFriend($request, $id);
    }
    public function friends(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->friendshipApi->friends($request, $id);
    }
    public function pendingRequests(ServerRequestInterface $request): Psr7Response
    {
        return $this->friendshipApi->pendingRequests($request);
    }
    public function visitors(ServerRequestInterface $request, int|string $id): Psr7Response
    {
        return $this->visitorApi->visitors($request, $id);
    }
    public function updateCover(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->updateCover($request);
    }
    public function uploadAvatar(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->uploadAvatar($request);
    }
    public function uploadCoverImage(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->uploadCoverImage($request);
    }
    public function selectPresetAvatar(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->selectPresetAvatar($request);
    }
    public function selectPresetCover(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->selectPresetCover($request);
    }
    public function presets(ServerRequestInterface $request): Psr7Response
    {
        return $this->mediaApi->presets($request);
    }

    public function getPrivacy(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $setting = $this->privacySettings->getByUserId($userId);

        return $this->jsonResponse([
            'user_id' => $setting->user_id,
            'dm_privacy' => $setting->dm_privacy,
            'birthday_visibility' => $setting->birthday_visibility,
            'friends_visibility' => $setting->friends_visibility,
            'show_profile_visitors' => $setting->show_profile_visitors,
        ]);
    }

    public function updatePrivacy(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $data = $this->parseInputData($request);
        $setting = $this->privacySettings->getByUserId($userId);
        $setting->user_id = $userId;
        $validPrivacy = [UserPrivacySetting::PRIVACY_EVERYONE, UserPrivacySetting::PRIVACY_FRIENDS, UserPrivacySetting::PRIVACY_NOBODY];

        if (isset($data['profile_visibility']) && in_array($data['profile_visibility'], $validPrivacy, true)) {
            $setting->profile_visibility = (string)$data['profile_visibility'];
        }
        if (isset($data['dm_privacy']) && in_array($data['dm_privacy'], $validPrivacy, true)) {
            $setting->dm_privacy = (string)$data['dm_privacy'];
        }
        if (isset($data['birthday_visibility']) && in_array($data['birthday_visibility'], $validPrivacy, true)) {
            $setting->birthday_visibility = (string)$data['birthday_visibility'];
        }
        if (isset($data['friends_visibility']) && in_array($data['friends_visibility'], $validPrivacy, true)) {
            $setting->friends_visibility = (string)$data['friends_visibility'];
        }
        if (isset($data['show_profile_visitors'])) {
            $setting->show_profile_visitors = !empty($data['show_profile_visitors']) ? 1 : 0;
        }

        $this->privacySettings->upsert($setting);

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.privacy_saved'),
            'settings' => [
                'profile_visibility' => $setting->profile_visibility,
                'dm_privacy' => $setting->dm_privacy,
                'birthday_visibility' => $setting->birthday_visibility,
                'friends_visibility' => $setting->friends_visibility,
                'show_profile_visitors' => $setting->show_profile_visitors,
            ],
        ]);
    }

    public function updateBirthday(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $data = $this->parseInputData($request);
        $birthday = !empty($data['birthday']) ? trim((string)$data['birthday']) : null;
        if ($birthday !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $birthday) !== 1) {
            $birthday = null;
        }

        $user = $this->users->find($userId);
        if ($user instanceof User) {
            if ($user->birthday !== null && $user->birthday !== '' && $user->birthday !== $birthday) {
                $isAdmin = false;
                if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
                    $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
                    $isAdmin = $auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS) || $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT);
                }
                if (!$isAdmin) {
                    return $this->jsonError($this->translator->trans('errors.birthday_locked', [], 'Birthday cannot be changed once set.'), 403);
                }
                if (function_exists('app') && app()->has(\App\Security\AuditLoggerInterface::class)) {
                    app(\App\Security\AuditLoggerInterface::class)->log('user.birthday_updated', $userId, [
                        'target_user_id' => $user->id,
                        'old_birthday' => $user->birthday,
                        'new_birthday' => $birthday,
                    ]);
                }
            }
            $user->birthday = $birthday;
            $this->users->save($user);
        }

        return $this->jsonResponse([
            'success' => true,
            'message' => $this->translator->trans('messages.birthday_saved'),
            'birthday' => $birthday,
        ]);
    }

    private function parseInputData(ServerRequestInterface $request): array
    {
        $body = json_decode((string)$request->getBody(), true);
        if (is_array($body)) {
            return $body;
        }

        $parsed = $request->getParsedBody();
        return is_array($parsed) ? $parsed : [];
    }
}
