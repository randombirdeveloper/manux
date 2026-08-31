<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\AuditLog;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Bookmark;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Entities\Role;
use App\Domain\Entities\Tag;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Entities\Vote;
use App\Infrastructure\Persistence\EntityManagerAuditLogRepository;
use App\Infrastructure\Persistence\EntityManagerBadgeRepository;
use App\Infrastructure\Persistence\EntityManagerBookmarkRepository;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerSettingsRepository;
use App\Infrastructure\Persistence\EntityManagerSubscriptionRepository;
use App\Infrastructure\Persistence\EntityManagerTagRepository;
use App\Infrastructure\Persistence\EntityManagerTokenRepository;
use App\Infrastructure\Persistence\EntityManagerVoteRepository;
use PHPUnit\Framework\TestCase;

final class DomainRepositoryIntegrationTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrationRunner = new MigrationRunner($connection);
        $migrationRunner->runUp();

        $this->em = new EntityManager($connection);
    }

    public function testRoleRepositoryCrudAndDomainMethods(): void
    {
        $repo = new EntityManagerRoleRepository($this->em);

        $role = new Role();
        $role->name = 'Moderator Lead';
        $role->code = 'mod_lead';
        $role->slug = 'mod-lead';
        $role->is_system = true;
        $role->is_default = false;
        $repo->save($role);

        $this->assertNotNull($role->id);
        $found = $repo->findByCode('mod_lead');
        $this->assertNotNull($found);
        $this->assertSame('Moderator Lead', $found->name);

        $systemRoles = $repo->findSystemRoles();
        $this->assertNotEmpty($systemRoles);
    }

    public function testTagRepositoryCrudAndPopular(): void
    {
        $repo = new EntityManagerTagRepository($this->em);

        $tag1 = new Tag();
        $tag1->name = 'JavaScript';
        $tag1->slug = 'javascript';
        $tag1->thread_count = 15;
        $repo->save($tag1);

        $tag2 = new Tag();
        $tag2->name = 'Rust';
        $tag2->slug = 'rust';
        $tag2->thread_count = 50;
        $repo->save($tag2);

        $found = $repo->findBySlug('rust');
        $this->assertNotNull($found);
        $this->assertSame(50, $found->thread_count);

        $popular = $repo->findPopular(10);
        $this->assertNotEmpty($popular);
        $this->assertSame('Rust', $popular[0]->name);
    }

    public function testBadgeRepositoryCrudAndMinReputation(): void
    {
        $repo = new EntityManagerBadgeRepository($this->em);

        $badge = new Badge();
        $badge->name = 'Top Solver';
        $badge->description = 'Solved 100 questions';
        $badge->min_reputation = 250;
        $repo->save($badge);

        $this->assertNotNull($badge->id);
        $eligible = $repo->findByMinReputation(300);
        $this->assertNotEmpty($eligible);
    }

    public function testVoteRepositoryPolymorphicAndSum(): void
    {
        $repo = new EntityManagerVoteRepository($this->em);

        $vote1 = new Vote();
        $vote1->user_id = 1;
        $vote1->votable_type = 'thread';
        $vote1->votable_id = 101;
        $vote1->value = 1;
        $repo->save($vote1);

        $vote2 = new Vote();
        $vote2->user_id = 2;
        $vote2->votable_type = 'thread';
        $vote2->votable_id = 101;
        $vote2->value = 1;
        $repo->save($vote2);

        $found = $repo->findByUserAndTarget(1, 'thread', 101);
        $this->assertNotNull($found);
        $this->assertSame(1, $found->value);

        $sum = $repo->sumByTarget('thread', 101);
        $this->assertSame(2, $sum);
    }

    public function testBookmarkRepositoryCrudAndExistence(): void
    {
        $repo = new EntityManagerBookmarkRepository($this->em);

        $bookmark = new Bookmark();
        $bookmark->user_id = 5;
        $bookmark->thread_id = 20;
        $repo->save($bookmark);

        $this->assertTrue($repo->existsForUser(5, 20));
        $this->assertFalse($repo->existsForUser(5, 99));

        $userBookmarks = $repo->findByUser(5);
        $this->assertNotEmpty($userBookmarks);

        $repo->delete($bookmark);
        $this->assertFalse($repo->existsForUser(5, 20));
    }

    public function testSubscriptionRepositoryCrud(): void
    {
        $repo = new EntityManagerSubscriptionRepository($this->em);

        $sub = new ThreadSubscription();
        $sub->user_id = 8;
        $sub->thread_id = 30;
        $repo->save($sub);

        $this->assertTrue($repo->existsForUser(8, 30));
        $this->assertFalse($repo->existsForUser(8, 31));

        $subscribers = $repo->subscribersOfThread(30);
        $this->assertContains(8, $subscribers);
    }

    public function testNotificationRepositoryUnreadAndMarkRead(): void
    {
        $repo = new EntityManagerNotificationRepository($this->em);

        $n1 = new NotificationEntity();
        $n1->user_id = 10;
        $n1->type = 'reply';
        $n1->data = json_encode(['thread' => 'Welcome']);
        $repo->save($n1);

        $n2 = new NotificationEntity();
        $n2->user_id = 10;
        $n2->type = 'mention';
        $n2->data = json_encode(['user' => 'admin']);
        $repo->save($n2);

        $this->assertSame(2, $repo->countUnreadByUser(10));

        $repo->markAsRead((int)$n1->id);
        $this->assertSame(1, $repo->countUnreadByUser(10));

        $marked = $repo->markAllAsReadForUser(10);
        $this->assertSame(1, $marked);
        $this->assertSame(0, $repo->countUnreadByUser(10));
    }

    public function testSettingsRepositoryUpsertAndMap(): void
    {
        $repo = new EntityManagerSettingsRepository($this->em);

        $repo->upsert('maintenance_mode', '1');
        $repo->upsert('forum_title', 'Ultra Forum');

        $setting = $repo->findByKey('forum_title');
        $this->assertNotNull($setting);
        $this->assertSame('Ultra Forum', $setting->value_text);

        $map = $repo->allAsMap();
        $this->assertArrayHasKey('maintenance_mode', $map);
        $this->assertSame('1', $map['maintenance_mode']);
        $this->assertSame('Ultra Forum', $map['forum_title']);
    }

    public function testTokenRepositorySaveAndRevoke(): void
    {
        $repo = new EntityManagerTokenRepository($this->em);

        $token = new PersonalAccessTokenEntity();
        $token->user_id = 12;
        $token->name = 'CLI Key';
        $token->token_hash = hash('sha256', 'plain-secret-token');
        $token->abilities_json = json_encode(['*']);
        $repo->save($token);

        $found = $repo->findByTokenHash($token->token_hash);
        $this->assertNotNull($found);
        $this->assertSame('CLI Key', $found->name);

        $active = $repo->findActiveByUser(12);
        $this->assertCount(1, $active);

        $revokedCount = $repo->revokeAllForUser(12);
        $this->assertSame(1, $revokedCount);

        $activeAfter = $repo->findActiveByUser(12);
        $this->assertCount(0, $activeAfter);
    }

    public function testConversationRepositoryCrud(): void
    {
        $repo = new EntityManagerConversationRepository($this->em);

        $conv = new Conversation();
        $conv->title = 'Dev Discussion';
        $conv->creator_id = 3;
        $repo->save($conv);

        $this->assertNotNull($conv->id);
        $userConvs = $repo->findByUser(3);
        $this->assertNotEmpty($userConvs);
        $this->assertSame('Dev Discussion', $userConvs[0]->title);
    }

    public function testAuditLogRepositoryCrud(): void
    {
        $repo = new EntityManagerAuditLogRepository($this->em);

        $log = new AuditLog();
        $log->user_id = 1;
        $log->action = 'user.banned';
        $log->entity_type = 'User';
        $log->entity_id = '99';
        $log->changes_json = json_encode(['status' => 'banned']);
        $log->ip_address = '127.0.0.1';
        $repo->save($log);

        $this->assertNotNull($log->id);
        $userLogs = $repo->findByUser(1);
        $this->assertNotEmpty($userLogs);

        $entityLogs = $repo->findByEntity('User', '99');
        $this->assertNotEmpty($entityLogs);

        $totalCount = $repo->countAll();
        $this->assertGreaterThanOrEqual(1, $totalCount);
    }
}
