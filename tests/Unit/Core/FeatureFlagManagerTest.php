<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\FeatureFlagDefinition;
use App\Core\FeatureFlagManager;
use App\Core\FeatureFlags;
use PHPUnit\Framework\TestCase;

final class FeatureFlagManagerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        FeatureFlagManager::getInstance()->reset();
    }

    protected function tearDown(): void
    {
        FeatureFlagManager::getInstance()->reset();
        parent::tearDown();
    }

    public function testDefaultFlagsRegistered(): void
    {
        $manager = FeatureFlagManager::getInstance();

        self::assertTrue($manager->isEnabled('new_editor'));
        self::assertFalse($manager->isEnabled('graphql_api'));
        self::assertFalse($manager->isEnabled('ai_moderation'));
        self::assertTrue($manager->isEnabled('dark_mode_v2'));
        self::assertTrue($manager->isEnabled('pwa_offline_v2'));
        self::assertTrue($manager->isEnabled('season_hub'));
        self::assertTrue($manager->isEnabled('explainable_moderation'));
        self::assertTrue($manager->isEnabled('personal_feed_v2'));
        self::assertTrue($manager->isEnabled('unified_search_v2'));
        self::assertTrue($manager->isEnabled('media_sync_v2'));
        self::assertTrue($manager->isEnabled('webauthn_passkey'));
        self::assertTrue($manager->isEnabled('moderation_appeals'));
        self::assertTrue($manager->isEnabled('advanced_polls'));
        self::assertFalse($manager->isEnabled('sub_communities'));
        self::assertTrue($manager->isEnabled('watch_parties'));
        self::assertTrue($manager->isEnabled('collaborative_lore'));
        self::assertFalse($manager->isEnabled('advanced_thread_moderation'));
        self::assertFalse($manager->isEnabled('thread_subscription_levels'));
        self::assertFalse($manager->isEnabled('auto_close_threads'));
        self::assertFalse($manager->isEnabled('scheduled_publication'));
        self::assertFalse($manager->isEnabled('activity_feed'));
        self::assertFalse($manager->isEnabled('wiki_posts'));
        self::assertFalse($manager->isEnabled('thread_ratings'));
        self::assertFalse($manager->isEnabled('notification_sounds'));
        self::assertFalse($manager->isEnabled('badge_progress'));
        self::assertFalse($manager->isEnabled('reply_by_email'));
    }

    public function testUnknownFlagReturnsFalse(): void
    {
        $manager = FeatureFlagManager::getInstance();
        self::assertFalse($manager->isEnabled('unknown_flag_test'));
    }

    public function testSetFlagBooleanOverride(): void
    {
        $manager = FeatureFlagManager::getInstance();

        $manager->setFlag('custom_flag', true);
        self::assertTrue($manager->isEnabled('custom_flag'));

        $manager->setFlag('custom_flag', false);
        self::assertFalse($manager->isEnabled('custom_flag'));
    }

    public function testSetFlagCallableOverride(): void
    {
        $manager = FeatureFlagManager::getInstance();

        $manager->setFlag('dynamic_flag', function (?int $userId): bool {
            return $userId === 42;
        });

        self::assertTrue($manager->isEnabled('dynamic_flag', 42));
        self::assertFalse($manager->isEnabled('dynamic_flag', 10));
        self::assertFalse($manager->isEnabled('dynamic_flag', null));
    }

    public function testFeatureFlagDefinitionTargetingUsers(): void
    {
        $manager = FeatureFlagManager::getInstance();
        $definition = new FeatureFlagDefinition(
            name: 'beta_users_only',
            enabled: true,
            allowedUserIds: [100, 200]
        );
        $manager->register($definition);

        self::assertTrue($manager->isEnabled('beta_users_only', 100));
        self::assertTrue($manager->isEnabled('beta_users_only', 200));
        self::assertFalse($manager->isEnabled('beta_users_only', 300));
        self::assertTrue($manager->isEnabled('beta_users_only', null));
    }

    public function testFeatureFlagDefinitionTargetingTenants(): void
    {
        $manager = FeatureFlagManager::getInstance();
        $definition = new FeatureFlagDefinition(
            name: 'tenant_scoped_feature',
            enabled: true,
            allowedTenantIds: [1, 2]
        );
        $manager->register($definition);

        self::assertTrue($manager->isEnabled('tenant_scoped_feature', null, 1));
        self::assertTrue($manager->isEnabled('tenant_scoped_feature', null, 2));
        self::assertFalse($manager->isEnabled('tenant_scoped_feature', null, 3));
    }

    public function testFeatureFlagRolloutPercentage(): void
    {
        $manager = FeatureFlagManager::getInstance();
        $definition = new FeatureFlagDefinition(
            name: 'rollout_experiment',
            enabled: true,
            rolloutPercentage: 50
        );
        $manager->register($definition);

        self::assertFalse($manager->isEnabled('rollout_experiment', null));

        $enabledCount = 0;
        for ($userId = 1; $userId <= 100; $userId++) {
            if ($manager->isEnabled('rollout_experiment', $userId)) {
                $enabledCount++;
            }
        }

        self::assertGreaterThan(30, $enabledCount);
        self::assertLessThan(70, $enabledCount);
    }

    public function testFeatureFlagDefinitionWithCustomRule(): void
    {
        $manager = FeatureFlagManager::getInstance();
        $definition = new FeatureFlagDefinition(
            name: 'vip_feature',
            enabled: true,
            customRule: function (?int $userId, ?int $tenantId, array $context): bool {
                return ($context['is_vip'] ?? false) === true;
            }
        );
        $manager->register($definition);

        self::assertTrue($manager->isEnabled('vip_feature', 1, null, ['is_vip' => true]));
        self::assertFalse($manager->isEnabled('vip_feature', 1, null, ['is_vip' => false]));
        self::assertFalse($manager->isEnabled('vip_feature', 1, null, []));
    }

    public function testFeatureFlagsFacadeMethods(): void
    {
        FeatureFlags::setFlag('facade_test_flag', true);
        self::assertTrue(FeatureFlags::isEnabled('facade_test_flag'));

        FeatureFlags::setFlag('facade_test_flag', false);
        self::assertFalse(FeatureFlags::isEnabled('facade_test_flag'));

        $all = FeatureFlags::all();
        self::assertArrayHasKey('facade_test_flag', $all);
        self::assertFalse($all['facade_test_flag']);
    }
}
