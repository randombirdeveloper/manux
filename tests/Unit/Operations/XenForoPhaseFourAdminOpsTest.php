<?php

declare(strict_types=1);

namespace Tests\Unit\Operations;

use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService;
use App\Modules\IdentityAccess\Application\Service\PermissionCombinationService;
use App\Modules\IdentityAccess\Application\Service\VisualPermissionMatrixService;
use App\Modules\Operations\Application\Service\AdminBatchUpdateService;
use App\Modules\Operations\Application\Service\AdminDeepSearchService;
use App\Modules\Operations\Application\Service\SystemRebuildAndHealthService;
use PHPUnit\Framework\TestCase;

final class XenForoPhaseFourAdminOpsTest extends TestCase
{
    public function testAdminDeepSearchIndexesSystemAndExtensionSettingsWithFocusSelectors(): void
    {
        $search = new AdminDeepSearchService(true);
        $search->registerExtensionSettings('seo_suite', 'SEO Suite', [
            'canonical_mode' => [
                'type' => 'select',
                'label' => 'Canonical URL Mode',
                'description' => 'Configure canonical link generation for threads',
            ],
        ]);
        $search->registerNavigationItems([
            [
                'key' => 'nav_rebuild_caches',
                'title' => 'Rebuild Caches',
                'url' => '/admin/maintenance/rebuild',
                'group' => 'maintenance',
            ],
        ]);

        $pwaResults = $search->search('pwa_mode');
        $this->assertNotEmpty($pwaResults);
        $this->assertSame('setting', $pwaResults[0]['type']);
        $this->assertSame('pwa_mode', $pwaResults[0]['key']);
        $this->assertStringContainsString('highlight=pwa_mode', $pwaResults[0]['url']);
        $this->assertStringContainsString('[name="pwa_mode"]', $pwaResults[0]['focus_selector']);

        $extResults = $search->search('canonical');
        $this->assertNotEmpty($extResults);
        $this->assertSame('extension_setting', $extResults[0]['type']);
        $this->assertSame('seo_suite.canonical_mode', $extResults[0]['key']);

        $navResults = $search->search('Rebuild Caches');
        $this->assertNotEmpty($navResults);
        $this->assertSame('/admin/maintenance/rebuild', $navResults[0]['url']);
    }

    public function testVisualPermissionMatrixUpdatesRulesAndRendersPills(): void
    {
        $analyzer = new NodePermissionAnalyzerService();
        $combinations = new PermissionCombinationService($analyzer);
        $matrixService = new VisualPermissionMatrixService($analyzer, $combinations);

        $catalog = [
            'forum.thread.create' => ['label' => 'Create Thread', 'group' => 'forum'],
            'forum.attachment.max_kb' => ['label' => 'Max Attachment KB', 'group' => 'forum', 'is_quota' => true],
        ];

        $updated = $matrixService->applyMatrixUpdate(
            (string)Role::ROLE_MEMBER,
            [
                'forum.thread.create' => NodePermissionAnalyzerService::STATE_ALLOW,
                'forum.attachment.max_kb' => NodePermissionAnalyzerService::STATE_ALLOW,
            ],
            [
                'forum.attachment.max_kb' => 4096,
            ],
            15
        );

        $this->assertSame(2, $updated);

        $user = new User(['id' => 7, 'username' => 'tester', 'role_id' => Role::ROLE_MEMBER]);
        $this->assertTrue($combinations->hasPermission($user, 'forum.thread.create', 15));
        $this->assertSame(4096, $combinations->getQuota($user, 'forum.attachment.max_kb', 15));

        $trace = $matrixService->analyzeUserPermission($user, 'forum.thread.create', 15);
        $this->assertTrue($trace['allowed']);
        $this->assertSame('tester', $trace['username']);

        $html = $matrixService->renderMatrixHtml((string)Role::ROLE_MEMBER, $catalog, 15);
        $this->assertStringContainsString('data-permission-slug=\'forum.thread.create\'', $html);
        $this->assertStringContainsString('name=\'quotas[forum.attachment.max_kb]\' value=\'4096\'', $html);
    }

    public function testAdminBatchUpdateThreadsAndUsers(): void
    {
        $batch = new AdminBatchUpdateService();

        $t1 = new Thread(['id' => 1, 'category_id' => 2, 'reply_count' => 0, 'is_locked' => false]);
        $t2 = new Thread(['id' => 2, 'category_id' => 2, 'reply_count' => 10, 'is_locked' => false]);
        $t3 = new Thread(['id' => 3, 'category_id' => 5, 'reply_count' => 0, 'is_locked' => false]);

        $threadRes = $batch->batchUpdateThreads(
            [$t1, $t2, $t3],
            ['category_id' => 2, 'max_replies' => 0],
            ['move_category_id' => 9, 'lock' => true, 'set_prefix_id' => 3],
            1
        );

        $this->assertSame(1, $threadRes['matched_count']);
        $this->assertSame([1], $threadRes['updated_ids']);
        $this->assertSame(9, $t1->category_id);
        $this->assertTrue($t1->is_locked);
        $this->assertSame(3, $t1->prefix_id);
        $this->assertSame(2, $t2->category_id);

        $u1 = new User(['id' => 10, 'role_id' => Role::ROLE_MEMBER, 'post_count' => 100]);
        $u2 = new User(['id' => 11, 'role_id' => Role::ROLE_MEMBER, 'post_count' => 5]);

        $userRes = $batch->batchUpdateUsers(
            [$u1, $u2],
            ['role_id' => Role::ROLE_MEMBER, 'min_posts' => 50],
            ['add_secondary_role_id' => Role::ROLE_VIP],
            1
        );

        $this->assertSame(1, $userRes['matched_count']);
        $this->assertSame([Role::ROLE_VIP], $u1->getSecondaryRoleIds());
        $this->assertSame([], $u2->getSecondaryRoleIds());
    }

    public function testSystemRebuildCountersAndFileHealthCheck(): void
    {
        $service = new SystemRebuildAndHealthService();

        $cat = new Category(['id' => 1, 'name' => 'General', 'slug' => 'general']);
        $thread = new Thread(['id' => 10, 'category_id' => 1, 'user_id' => 1, 'title' => 'T10', 'slug' => 't10', 'created_at' => '2026-10-14 08:00:00']);
        $p1 = new Post(['id' => 100, 'thread_id' => 10, 'user_id' => 1, 'content' => 'OP', 'created_at' => '2026-10-14 08:00:00']);
        $p2 = new Post(['id' => 101, 'thread_id' => 10, 'user_id' => 2, 'author_name' => 'bob', 'content' => 'Reply', 'is_solution' => true, 'created_at' => '2026-10-14 09:00:00']);
        $user1 = new User(['id' => 1, 'post_count' => 0]);
        $user2 = new User(['id' => 2, 'post_count' => 0]);

        $rebuildStats = $service->rebuildForumCounters([$cat], [$thread], [$p1, $p2]);
        $this->assertSame(1, $rebuildStats['rebuilt_threads']);
        $this->assertSame(1, $rebuildStats['rebuilt_categories']);
        $this->assertSame(1, $thread->reply_count);
        $this->assertTrue($thread->is_solved);
        $this->assertSame(1, $cat->threads_count);
        $this->assertSame(2, $cat->posts_count);
        $this->assertSame(101, $cat->last_post_id);

        $service->rebuildUserPostCounts([$user1, $user2], [$p1, $p2]);
        $this->assertSame(1, $user1->post_count);
        $this->assertSame(1, $user2->post_count);

        $initialFiles = [
            'core_a.php' => '<?php echo "A";',
            'core_b.php' => '<?php echo "B";',
        ];

        $manifest = $service->generateFileIntegrityManifest(['core_a.php', 'core_b.php'], '/virtual', $initialFiles);
        $healthyReport = $service->verifyFileIntegrity($manifest, '/virtual', $initialFiles);
        $this->assertTrue($healthyReport['healthy']);
        $this->assertSame(2, $healthyReport['verified_count']);

        $tamperedFiles = [
            'core_a.php' => '<?php echo "A";',
            'core_b.php' => '<?php echo "TAMPERED";',
        ];
        $tamperedReport = $service->verifyFileIntegrity($manifest, '/virtual', $tamperedFiles);
        $this->assertFalse($tamperedReport['healthy']);
        $this->assertSame(['core_b.php'], $tamperedReport['modified_files']);
    }
}
