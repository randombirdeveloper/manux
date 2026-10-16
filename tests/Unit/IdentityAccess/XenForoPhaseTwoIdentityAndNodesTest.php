<?php

declare(strict_types=1);

namespace Tests\Unit\IdentityAccess;

use App\Domain\Entities\Category;
use App\Domain\Entities\Role;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Modules\Forum\Application\Service\ForumNodeTypeService;
use App\Modules\Forum\Application\Service\ThreadTypeAndFieldService;
use App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService;
use App\Modules\IdentityAccess\Application\Service\PermissionCombinationService;
use App\Modules\IdentityAccess\Application\Service\UserGroupPromotionService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class XenForoPhaseTwoIdentityAndNodesTest extends TestCase
{
    public function testUserSecondaryRolesAndEffectiveRoleIds(): void
    {
        $user = new User([
            'id' => 10,
            'username' => 'xen_user',
            'role_id' => Role::ROLE_MEMBER,
        ]);

        $this->assertSame([], $user->getSecondaryRoleIds());
        $this->assertSame([Role::ROLE_MEMBER], $user->getEffectiveRoleIds());

        $this->assertFalse($user->addSecondaryRoleId(Role::ROLE_MEMBER));
        $this->assertTrue($user->addSecondaryRoleId(Role::ROLE_VIP));
        $this->assertTrue($user->addSecondaryRoleId(Role::ROLE_MODERATOR));
        $this->assertFalse($user->addSecondaryRoleId(Role::ROLE_VIP));

        $this->assertSame([Role::ROLE_MODERATOR, Role::ROLE_VIP], $user->getSecondaryRoleIds());
        $this->assertSame([Role::ROLE_MODERATOR, Role::ROLE_VIP, Role::ROLE_MEMBER], $user->getEffectiveRoleIds());

        $this->assertTrue($user->removeSecondaryRoleId(Role::ROLE_MODERATOR));
        $this->assertSame([Role::ROLE_VIP], $user->getSecondaryRoleIds());
    }

    public function testNodePermissionQuotasAndCompiledPermissionCombinations(): void
    {
        $analyzer = new NodePermissionAnalyzerService();
        $analyzer->setRoleInheritance((string)Role::ROLE_VIP, [(string)Role::ROLE_MEMBER]);

        $analyzer->setRolePermission((string)Role::ROLE_MEMBER, 'forum.thread.create', NodePermissionAnalyzerService::STATE_ALLOW);
        $analyzer->setRoleQuota((string)Role::ROLE_MEMBER, 'forum.attachment.max_kb', 2048);
        $analyzer->setRoleQuota((string)Role::ROLE_VIP, 'forum.attachment.max_kb', 10240);

        $analyzer->setNodePermission(50, (string)Role::ROLE_MEMBER, 'forum.thread.create', NodePermissionAnalyzerService::STATE_NEVER);
        $analyzer->setNodeQuota(60, (string)Role::ROLE_VIP, 'forum.attachment.max_kb', NodePermissionAnalyzerService::QUOTA_UNLIMITED);

        $combinations = new PermissionCombinationService($analyzer);

        $user = new User([
            'id' => 15,
            'role_id' => Role::ROLE_MEMBER,
            'secondary_role_ids' => (string)Role::ROLE_VIP,
        ]);

        $this->assertSame('roles:4,5', $combinations->buildCombinationHash($user));
        $this->assertTrue($combinations->hasPermission($user, 'forum.thread.create'));
        $this->assertFalse($combinations->hasPermission($user, 'forum.thread.create', 50));

        $this->assertSame(10240, $combinations->getQuota($user, 'forum.attachment.max_kb'));
        $this->assertSame(-1, $combinations->getQuota($user, 'forum.attachment.max_kb', 60));

        $analyzer->setNodePermission(70, (string)Role::ROLE_MEMBER, 'forum.attachment.max_kb', NodePermissionAnalyzerService::STATE_NEVER);
        $combinations->invalidateAll();
        $this->assertSame(0, $combinations->getQuota($user, 'forum.attachment.max_kb', 70));
    }

    public function testSecondaryUserGroupPromotionAndAutomaticDemotion(): void
    {
        $service = new UserGroupPromotionService();
        $service->registerSecondaryRule(
            'trusted_contributor',
            [
                'min_posts' => 25,
                'min_reputation' => 10,
                'max_warning_points' => 2,
            ],
            Role::ROLE_VIP,
            'VIP',
            10
        );

        $user = new User([
            'id' => 20,
            'role_id' => Role::ROLE_MEMBER,
            'post_count' => 30,
            'reputation' => 15,
            'status' => 1,
        ]);

        $promoted = $service->evaluateAndPromote($user, 0);
        $this->assertCount(1, $promoted);
        $this->assertSame('promoted_secondary', $promoted[0]['action']);
        $this->assertSame(Role::ROLE_MEMBER, $user->role_id);
        $this->assertSame([Role::ROLE_VIP], $user->getSecondaryRoleIds());

        $demoted = $service->evaluateAndPromote($user, 5);
        $this->assertCount(1, $demoted);
        $this->assertSame('demoted_secondary', $demoted[0]['action']);
        $this->assertSame([], $user->getSecondaryRoleIds());
    }

    public function testCustomThreadFieldRegexValidationAndFiltering(): void
    {
        $fields = new ThreadTypeAndFieldService();
        $fields->registerCategoryField(7, 'version_tag', [
            'label' => 'Version Tag',
            'type' => 'text',
            'required' => true,
            'regex' => '/^v\d+\.\d+(\.\d+)?$/',
        ]);

        $encoded = $fields->validateAndEncodeCustomFields(7, ['version_tag' => 'v2.3.1']);
        $this->assertStringContainsString('v2.3.1', $encoded);

        $t1 = new Thread(['id' => 1, 'category_id' => 7, 'custom_fields' => '{"version_tag":"v2.3.1","os":"linux"}']);
        $t2 = new Thread(['id' => 2, 'category_id' => 7, 'custom_fields' => '{"version_tag":"v1.0.0","os":"windows"}']);

        $filtered = $fields->filterThreadsByCustomField([$t1, $t2], 'os', 'linux');
        $this->assertCount(1, $filtered);
        $this->assertSame(1, $filtered[0]->id);

        $this->expectException(InvalidArgumentException::class);
        $fields->validateAndEncodeCustomFields(7, ['version_tag' => 'invalid-version']);
    }

    public function testForumNodeTypeBehaviorAndThreadDefaults(): void
    {
        $nodeService = new ForumNodeTypeService();

        $questionCat = new Category(['id' => 1, 'node_type' => 'question']);
        $qBehavior = $nodeService->resolveNodeBehavior($questionCat);
        $this->assertTrue($qBehavior['allows_new_threads']);
        $this->assertTrue($qBehavior['supports_solution_marking']);
        $this->assertSame('question', $qBehavior['default_thread_type']);

        $newThread = new Thread(['category_id' => 1]);
        $nodeService->applyNodeDefaultsToThread($questionCat, $newThread);
        $this->assertSame('question', $newThread->thread_type);

        $linkCat = new Category(['id' => 2, 'node_type' => 'link', 'link_url' => 'https://example.com/docs']);
        $lBehavior = $nodeService->resolveNodeBehavior($linkCat);
        $this->assertFalse($lBehavior['allows_new_threads']);
        $this->assertTrue($lBehavior['is_external_redirect']);
        $this->assertSame('https://example.com/docs', $lBehavior['redirect_url']);
    }
}
