<?php

declare(strict_types=1);

namespace Tests\Unit\Moderation;

use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Application\Service\UrlUnfurlService;
use App\Modules\IdentityAccess\Application\Service\UserCriteriaEvaluator;
use App\Modules\IdentityAccess\Application\Service\UserUpgradeService;
use App\Modules\Moderation\Application\Service\GraduatedWarningActionService;
use App\Modules\Moderation\Application\Service\SpamCleanerService;
use PHPUnit\Framework\TestCase;

final class XenForoPhaseFiveModerationAndCommunityTest extends TestCase
{
    public function testSpamCleanerBansUserDeletesContentAndSupportsAtomicUndo(): void
    {
        $cleaner = new SpamCleanerService();

        $spammer = new User([
            'id' => 44,
            'username' => 'spam_bot',
            'status' => 1,
            'signature' => 'Buy cheap watches!',
        ]);

        $spamThread = new Thread(['id' => 10, 'user_id' => 44, 'title' => 'Spam 1']);
        $otherThread = new Thread(['id' => 11, 'user_id' => 1, 'title' => 'Legit']);
        $spamPost = new Post(['id' => 200, 'thread_id' => 11, 'user_id' => 44, 'content' => 'Spam reply']);

        $snapshot = $cleaner->cleanSpammer($spammer, 1, [$spamThread, $otherThread], [$spamPost]);

        $this->assertTrue($spammer->isBanned());
        $this->assertNull($spammer->signature);
        $this->assertNotNull($spamThread->deleted_at);
        $this->assertNull($otherThread->deleted_at);
        $this->assertNotNull($spamPost->deleted_at);
        $this->assertSame([10], $snapshot['deleted_thread_ids']);
        $this->assertSame([200], $snapshot['deleted_post_ids']);

        $undo = $cleaner->undoSpamClean($spammer, 1, [$spamThread, $otherThread], [$spamPost]);
        $this->assertTrue($undo['restored']);
        $this->assertTrue($spammer->isActive());
        $this->assertSame('Buy cheap watches!', $spammer->signature);
        $this->assertNull($spamThread->deleted_at);
        $this->assertNull($spamPost->deleted_at);
    }

    public function testGraduatedWarningActionsEnforceThresholdsInOrder(): void
    {
        $warnings = new GraduatedWarningActionService();
        $warnings->registerThreshold(30, GraduatedWarningActionService::ACTION_ADD_SECONDARY_ROLE, 9);
        $warnings->registerThreshold(75, GraduatedWarningActionService::ACTION_TEMP_SUSPEND, null, 7);
        $warnings->registerThreshold(100, GraduatedWarningActionService::ACTION_PERMANENT_BAN);

        $user = new User(['id' => 50, 'role_id' => Role::ROLE_MEMBER, 'status' => 1]);

        $triggered35 = $warnings->evaluateThresholds($user, 35);
        $this->assertCount(1, $triggered35);
        $this->assertSame([9], $user->getSecondaryRoleIds());
        $this->assertTrue($user->isActive());

        $triggered80 = $warnings->evaluateThresholds($user, 80);
        $this->assertCount(2, $triggered80);
        $this->assertTrue($user->isSuspended());

        $triggered10 = $warnings->evaluateThresholds($user, 10);
        $this->assertCount(0, $triggered10);
        $this->assertSame([], $user->getSecondaryRoleIds());
    }

    public function testUserCriteriaEvaluatorFiltersTargetedNoticesAndTrophies(): void
    {
        $evaluator = new UserCriteriaEvaluator();

        $user = new User([
            'id' => 77,
            'role_id' => Role::ROLE_MEMBER,
            'secondary_role_ids' => (string)Role::ROLE_VIP,
            'post_count' => 120,
            'reputation' => 45,
            'email_verified_at' => '2026-01-01 00:00:00',
            'two_factor_secret' => 'SECRET123',
            'avatar' => 'avatar.png',
        ]);

        $items = [
            [
                'id' => 'vip_veteran_notice',
                'criteria' => [
                    'min_posts' => 100,
                    'secondary_role_in' => [Role::ROLE_VIP],
                    'require_two_factor' => true,
                    'max_warning_points' => 5,
                ],
            ],
            [
                'id' => 'newbie_welcome_notice',
                'criteria' => [
                    'max_posts' => 5,
                ],
            ],
        ];

        $matched = $evaluator->filterMatchingItems($user, $items, ['warning_points' => 0]);
        $this->assertCount(1, $matched);
        $this->assertSame('vip_veteran_notice', $matched[0]['id']);
    }

    public function testUrlUnfurlServiceBlocksSsrfAndRendersOpenGraphCard(): void
    {
        $unfurl = new UrlUnfurlService();

        $this->assertFalse($unfurl->isSafePublicUrl('http://127.0.0.1/admin'));
        $this->assertFalse($unfurl->isSafePublicUrl('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse($unfurl->isSafePublicUrl('http://192.168.1.10/config'));
        $this->assertFalse($unfurl->isSafePublicUrl('javascript:alert(1)'));
        $this->assertTrue($unfurl->isSafePublicUrl('https://xenforo.com/community'));

        $sampleHtml = '<html><head>'
            . '<meta property="og:title" content="XenForo 2.3 Released">'
            . '<meta property="og:description" content="Enterprise community platform release notes.">'
            . '<meta property="og:image" content="https://xenforo.com/assets/og.png">'
            . '<meta property="og:site_name" content="XenForo">'
            . '</head></html>';

        $meta = $unfurl->extractMetadataFromHtml('https://xenforo.com/community', $sampleHtml);
        $this->assertSame('XenForo 2.3 Released', $meta['title']);
        $this->assertSame('Enterprise community platform release notes.', $meta['description']);
        $this->assertSame('https://xenforo.com/assets/og.png', $meta['image_url']);

        $cardHtml = $unfurl->renderUnfurlCardHtml($meta);
        $this->assertStringContainsString('data-unfurl-card=\'true\'', $cardHtml);
        $this->assertStringContainsString('XenForo 2.3 Released', $cardHtml);
    }

    public function testUserUpgradeServiceGrantsSecondaryRoleAndAutoDowngradesOnExpiry(): void
    {
        $upgrades = new UserUpgradeService();
        $upgrades->registerPlan('vip_monthly', 'VIP Monthly', 999, 'USD', 30, Role::ROLE_VIP);

        $user = new User(['id' => 88, 'role_id' => Role::ROLE_MEMBER]);
        $now = 1760000000;

        $sub = $upgrades->purchaseUpgrade($user, 'vip_monthly', 'pay_ref_001', $now);
        $this->assertSame('active', $sub['status']);
        $this->assertSame([Role::ROLE_VIP], $user->getSecondaryRoleIds());

        $notExpiredYet = $upgrades->expireDueSubscriptions([88 => $user], $now + (10 * 86400));
        $this->assertCount(0, $notExpiredYet);
        $this->assertSame([Role::ROLE_VIP], $user->getSecondaryRoleIds());

        $expired = $upgrades->expireDueSubscriptions([88 => $user], $now + (31 * 86400));
        $this->assertCount(1, $expired);
        $this->assertSame('expired', $expired[0]['status']);
        $this->assertSame([], $user->getSecondaryRoleIds());
    }
}
