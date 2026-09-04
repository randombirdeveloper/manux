<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\PersistenceException;
use PHPUnit\Framework\TestCase;

final class OrmCoreCapabilitiesTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private string $dbPath;
    private static string $templateDb;

    public static function setUpBeforeClass(): void
    {
        self::$templateDb = __DIR__ . '/../../storage/test_orm_tpl_' . uniqid('', true) . '.sqlite';
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => self::$templateDb,
        ]);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public static function tearDownAfterClass(): void
    {
        if (file_exists(self::$templateDb)) {
            @unlink(self::$templateDb);
        }
    }

    protected function setUp(): void
    {
        $this->dbPath = __DIR__ . '/../../storage/test_orm_' . uniqid('', true) . '.sqlite';
        copy(self::$templateDb, $this->dbPath);

        $this->connection = new Connection([
            'driver' => 'sqlite',
            'database' => $this->dbPath,
        ]);
        $this->em = new EntityManager($this->connection);
    }

    protected function tearDown(): void
    {
        if (file_exists($this->dbPath)) {
            @unlink($this->dbPath);
        }
    }

    public function testNullAndNotNullSemantics(): void
    {
        $user1 = new User();
        $user1->username = 'active_user';
        $user1->email = 'active@example.com';
        $user1->password_hash = 'hash1';
        $user1->role_id = 1;
        $user1->status = 1;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'banned_user';
        $user2->email = 'banned@example.com';
        $user2->password_hash = 'hash2';
        $user2->role_id = 1;
        $user2->status = 0;
        $this->em->persist($user2);
        $this->em->flush();

        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = $user1->id;
        $thread->title = 'Sample Thread';
        $thread->slug = 'sample-thread';
        $thread->deleted_at = null;
        $this->em->persist($thread);
        $this->em->flush();

        $foundNull = $this->em->findBy(Thread::class, ['deleted_at' => null]);
        self::assertCount(1, $foundNull);

        $foundNotNullOp = $this->em->findBy(User::class, ['email' => ['operator' => 'IS NOT NULL']]);
        self::assertCount(2, $foundNotNullOp);
    }

    public function testInSemanticsAndEmptyArray(): void
    {
        $user1 = new User();
        $user1->username = 'user_in_1';
        $user1->email = 'in1@example.com';
        $user1->password_hash = 'hash';
        $user1->role_id = 1;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'user_in_2';
        $user2->email = 'in2@example.com';
        $user2->password_hash = 'hash';
        $user2->role_id = 1;
        $this->em->persist($user2);
        $this->em->flush();

        $found = $this->em->findBy(User::class, ['id' => [$user1->id, $user2->id]]);
        self::assertCount(2, $found);

        $emptyFound = $this->em->findBy(User::class, ['id' => []]);
        self::assertCount(0, $emptyFound);
    }

    public function testComparisonAndLikeOperators(): void
    {
        $user1 = new User();
        $user1->username = 'moderator_alpha';
        $user1->email = 'alpha@example.com';
        $user1->password_hash = 'hash';
        $user1->role_id = 2;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'member_beta';
        $user2->email = 'beta@example.com';
        $user2->password_hash = 'hash';
        $user2->role_id = 1;
        $this->em->persist($user2);
        $this->em->flush();

        $greater = $this->em->findBy(User::class, ['role_id' => ['operator' => '>=', 'value' => 2]]);
        self::assertCount(1, $greater);
        self::assertSame('moderator_alpha', $greater[0]->username);

        $like = $this->em->findBy(User::class, ['username' => ['operator' => 'LIKE', 'value' => '%beta%']]);
        self::assertCount(1, $like);
        self::assertSame('member_beta', $like[0]->username);

        $notLike = $this->em->findBy(User::class, [
            'id' => [$user1->id, $user2->id],
            'username' => ['operator' => 'NOT LIKE', 'value' => '%alpha%']
        ]);
        self::assertCount(1, $notLike);
        self::assertSame('member_beta', $notLike[0]->username);
    }

    public function testOrGroupCriteria(): void
    {
        $user1 = new User();
        $user1->username = 'special_admin';
        $user1->email = 'admin@example.com';
        $user1->password_hash = 'hash';
        $user1->role_id = 3;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'special_mod';
        $user2->email = 'mod@example.com';
        $user2->password_hash = 'hash';
        $user2->role_id = 2;
        $this->em->persist($user2);

        $user3 = new User();
        $user3->username = 'regular_user';
        $user3->email = 'user@example.com';
        $user3->password_hash = 'hash';
        $user3->role_id = 1;
        $this->em->persist($user3);
        $this->em->flush();

        $results = $this->em->findBy(User::class, [
            '$or' => [
                ['username' => 'special_admin'],
                ['role_id' => 2],
            ]
        ]);
        self::assertCount(2, $results);
    }

    public function testUnmappedFieldRejection(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->findBy(User::class, ['non_existent_column' => 'test']);
    }

    public function testInvalidOrderDirectionRejection(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->findBy(User::class, [], ['id' => 'INVALID_DIRECTION']);
    }

    public function testNegativeLimitRejection(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->findBy(User::class, [], [], -5);
    }

    public function testNegativeOffsetRejection(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->findBy(User::class, [], [], 10, -1);
    }

    public function testExistsAndSum(): void
    {
        $user = new User();
        $user->username = 'sum_user';
        $user->email = 'sum@example.com';
        $user->password_hash = 'hash';
        $user->role_id = 4;
        $this->em->persist($user);
        $this->em->flush();

        self::assertTrue($this->em->exists(User::class, ['username' => 'sum_user']));
        self::assertFalse($this->em->exists(User::class, ['username' => 'ghost']));

        $sum = $this->em->sum(User::class, 'role_id', ['username' => 'sum_user']);
        self::assertSame(4, $sum);
    }

    public function testUpdateWhereRejectsPrimaryKey(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->updateWhere(User::class, ['id' => 999], ['username' => 'test']);
    }

    public function testUpdateWhereRejectsOptimisticLockVersion(): void
    {
        $this->expectException(PersistenceException::class);
        $this->em->updateWhere(Thread::class, ['version' => 999], ['id' => 1]);
    }

    public function testUpdateWhereAndAffectedRows(): void
    {
        $user1 = new User();
        $user1->username = 'batch_1';
        $user1->email = 'b1@example.com';
        $user1->password_hash = 'hash';
        $user1->role_id = 1;
        $user1->status = 0;
        $this->em->persist($user1);

        $user2 = new User();
        $user2->username = 'batch_2';
        $user2->email = 'b2@example.com';
        $user2->password_hash = 'hash';
        $user2->role_id = 1;
        $user2->status = 0;
        $this->em->persist($user2);
        $this->em->flush();

        $affected = $this->em->updateWhere(User::class, ['status' => 1], ['role_id' => 1, 'status' => 0]);
        self::assertSame(2, $affected);

        $updatedUsers = $this->em->findBy(User::class, ['status' => 1, 'role_id' => 1]);
        self::assertCount(2, $updatedUsers);
    }

    public function testDeleteWhereSoftDeleteAndPhysicalDelete(): void
    {
        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = 1;
        $thread->title = 'Thread To Soft Delete';
        $thread->slug = 'thread-to-soft-delete';
        $this->em->persist($thread);
        $this->em->flush();

        $affectedSoft = $this->em->deleteWhere(Thread::class, ['id' => $thread->id]);
        self::assertSame(1, $affectedSoft);

        $visible = $this->em->find(Thread::class, $thread->id);
        self::assertNull($visible);

        $user = new User();
        $user->username = 'user_to_physical_delete';
        $user->email = 'phys@example.com';
        $user->password_hash = 'hash';
        $user->role_id = 1;
        $this->em->persist($user);
        $this->em->flush();

        $affectedPhysical = $this->em->deleteWhere(User::class, ['id' => $user->id]);
        self::assertSame(1, $affectedPhysical);

        $userFound = $this->em->find(User::class, $user->id);
        self::assertNull($userFound);
    }
}
