<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\MediaLibraryPlugin;

use App\Auth\Contracts\PermissionCheckerInterface;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierTemplate;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\TierTemplateStatus;
use PHPUnit\Framework\TestCase;

final class MediaPolicyServiceTest extends TestCase
{
    private $friendships;
    private $rbac;
    private $privacyRepo;
    private MediaPolicyService $service;

    protected function setUp(): void
    {
        $this->friendships = $this->createMock(UserFriendshipRepositoryInterface::class);
        $this->rbac = $this->createMock(PermissionCheckerInterface::class);
        $this->privacyRepo = $this->createMock(UserPrivacySettingRepositoryInterface::class);

        $defaultPrivacy = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_EVERYONE,
        ]);
        $this->privacyRepo->method('getByUserId')->willReturn($defaultPrivacy);

        $this->rbac->method('roleHasPermission')->willReturnCallback(function (int $roleId, string $perm): bool {
            if ($roleId === 3 && in_array($perm, ['library.view_private', 'tier_lists.view_private', 'custom_lists.view_private'], true)) {
                return true;
            }
            return false;
        });

        $this->service = new MediaPolicyService($this->friendships, $this->rbac, $this->privacyRepo);
    }

    public function testCanViewEntryPublicAndPrivate(): void
    {
        $publicEntry = new MediaEntry(1, 'default', 10, 100, MediaLibraryStatus::WATCHING, 8.0, 5, 0.0, 0, null, null, null, false, 0, '2026-01-01', '2026-01-01');
        $privateEntry = new MediaEntry(2, 'default', 10, 100, MediaLibraryStatus::WATCHING, 8.0, 5, 0.0, 0, null, null, null, true, 0, '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canViewEntry(0, null, $publicEntry));
        $this->assertTrue($this->service->canViewEntry(99, 4, $publicEntry));

        $this->assertFalse($this->service->canViewEntry(0, null, $privateEntry));
        $this->assertFalse($this->service->canViewEntry(99, 4, $privateEntry));
        $this->assertTrue($this->service->canViewEntry(10, 4, $privateEntry));
        $this->assertTrue($this->service->canViewEntry(99, 1, $privateEntry));

        $this->assertTrue($this->service->canViewEntry(88, 3, $privateEntry));
        $this->assertFalse($this->service->canViewEntry(88, 2, $privateEntry));
    }

    public function testCanManageEntry(): void
    {
        $entry = new MediaEntry(1, 'default', 10, 100, MediaLibraryStatus::WATCHING, 8.0, 5, 0.0, 0, null, null, null, false, 0, '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canManageEntry(10, 4, $entry));
        $this->assertFalse($this->service->canManageEntry(99, 4, $entry));
        $this->assertTrue($this->service->canManageEntry(99, 1, $entry));
    }

    public function testCanViewCustomListVisibility(): void
    {
        $publicList = new MediaCustomList(1, 'default', 10, 'Public', 'public', null, MediaVisibility::PUBLIC, false, 0, '2026-01-01', '2026-01-01');
        $friendsList = new MediaCustomList(2, 'default', 10, 'Friends', 'friends', null, MediaVisibility::FRIENDS_ONLY, false, 0, '2026-01-01', '2026-01-01');
        $privateList = new MediaCustomList(3, 'default', 10, 'Private', 'private', null, MediaVisibility::PRIVATE, false, 0, '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canViewCustomList(0, null, $publicList));
        $this->assertTrue($this->service->canViewCustomList(10, 4, $privateList));
        $this->assertFalse($this->service->canViewCustomList(20, 4, $privateList));
        $this->assertTrue($this->service->canViewCustomList(20, 1, $privateList));

        $this->friendships->method('areFriends')->willReturnMap([
            [10, 20, true],
            [10, 30, false],
        ]);

        $this->assertTrue($this->service->canViewCustomList(20, 4, $friendsList));
        $this->assertFalse($this->service->canViewCustomList(30, 4, $friendsList));
        $this->assertFalse($this->service->canViewCustomList(0, null, $friendsList));
    }

    public function testCanManageCustomList(): void
    {
        $list = new MediaCustomList(1, 'default', 10, 'My List', 'my-list', null, MediaVisibility::PUBLIC, false, 0, '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canManageCustomList(10, 4, $list));
        $this->assertFalse($this->service->canManageCustomList(20, 4, $list));
        $this->assertTrue($this->service->canManageCustomList(20, 1, $list));
    }

    public function testCanViewAndManageTierList(): void
    {
        $publicTierList = new MediaTierList(1, 'default', 10, null, 'Public Tier', 'public-tier', null, MediaVisibility::PUBLIC, null, null, [], '2026-01-01', '2026-01-01');
        $friendsTierList = new MediaTierList(2, 'default', 10, null, 'Friends Tier', 'friends-tier', null, MediaVisibility::FRIENDS_ONLY, null, null, [], '2026-01-01', '2026-01-01');
        $privateTierList = new MediaTierList(3, 'default', 10, null, 'Private Tier', 'private-tier', null, MediaVisibility::PRIVATE, null, null, [], '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canViewTierList(0, null, $publicTierList));
        $this->assertTrue($this->service->canViewTierList(10, 4, $privateTierList));
        $this->assertFalse($this->service->canViewTierList(50, 4, $privateTierList));
        $this->assertFalse($this->service->canViewTierList(50, 2, $privateTierList));
        $this->assertTrue($this->service->canViewTierList(50, 3, $privateTierList));

        $this->friendships->method('areFriends')->willReturnMap([
            [10, 20, true],
            [10, 30, false],
        ]);
        $this->assertTrue($this->service->canViewTierList(20, 4, $friendsTierList));
        $this->assertFalse($this->service->canViewTierList(30, 4, $friendsTierList));

        $this->assertTrue($this->service->canManageTierList(10, 4, $publicTierList));
        $this->assertFalse($this->service->canManageTierList(20, 4, $publicTierList));
        $this->assertTrue($this->service->canManageTierList(20, 1, $publicTierList));
    }

    public function testProfilePrivacyUpperBoundBlocksPublicLists(): void
    {
        $hiddenPrivacy = new UserPrivacySetting([
            'profile_visibility' => UserPrivacySetting::PRIVACY_NOBODY,
        ]);
        $privatePrivacyRepo = $this->createMock(UserPrivacySettingRepositoryInterface::class);
        $privatePrivacyRepo->method('getByUserId')->willReturn($hiddenPrivacy);

        $strictService = new MediaPolicyService($this->friendships, $this->rbac, $privatePrivacyRepo);

        $publicTierList = new MediaTierList(1, 'default', 10, null, 'Public Tier', 'public-tier', null, MediaVisibility::PUBLIC, null, null, [], '2026-01-01', '2026-01-01');

        $this->assertFalse($strictService->canViewTierList(99, 4, $publicTierList));
        $this->assertTrue($strictService->canViewTierList(10, 4, $publicTierList));
        $this->assertTrue($strictService->canViewTierList(99, 1, $publicTierList));
    }

    public function testTierTemplatePermissions(): void
    {
        $approvedTemplate = new MediaTierTemplate(1, null, 10, 'Approved', 'approved', null, 'Anime', [], [], TierTemplateStatus::APPROVED, 1, '2026-01-01', null, 0, '2026-01-01', '2026-01-01');
        $draftTemplate = new MediaTierTemplate(2, null, 10, 'Draft', 'draft', null, 'Anime', [], [], TierTemplateStatus::DRAFT, null, null, null, 0, '2026-01-01', '2026-01-01');

        $this->assertTrue($this->service->canViewTierTemplate(0, null, $approvedTemplate));
        $this->assertTrue($this->service->canViewTierTemplate(99, 4, $approvedTemplate));

        $this->assertFalse($this->service->canViewTierTemplate(0, null, $draftTemplate));
        $this->assertFalse($this->service->canViewTierTemplate(99, 4, $draftTemplate));
        $this->assertTrue($this->service->canViewTierTemplate(10, 4, $draftTemplate));
        $this->assertTrue($this->service->canViewTierTemplate(99, 1, $draftTemplate));

        $this->assertTrue($this->service->canManageTierTemplate(10, 4, $draftTemplate));
        $this->assertFalse($this->service->canManageTierTemplate(99, 4, $draftTemplate));
        $this->assertTrue($this->service->canManageTierTemplate(99, 1, $draftTemplate));

        $this->assertTrue($this->service->canReviewTierTemplate(99, 1));
        $this->assertTrue($this->service->canReviewTierTemplate(99, 2));
        $this->assertFalse($this->service->canReviewTierTemplate(99, 4));
        $this->assertFalse($this->service->canReviewTierTemplate(0, null));
    }

    public function testCanLikeListRules(): void
    {
        $this->assertFalse($this->service->canLikeList(0, null));
        $this->assertFalse($this->service->canLikeList(10, 6));
        $this->assertFalse($this->service->canLikeList(10, 7));
        $this->assertTrue($this->service->canLikeList(10, 1));
        $this->assertTrue($this->service->canLikeList(10, 2));
        $this->assertTrue($this->service->canLikeList(10, 3));
        $this->assertTrue($this->service->canLikeList(10, 4));
        $this->assertTrue($this->service->canLikeList(10, 5));
        $this->assertTrue($this->service->canLikeList(10, null));
    }
}
