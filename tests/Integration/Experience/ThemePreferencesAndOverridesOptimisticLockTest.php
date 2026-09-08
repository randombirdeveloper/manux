<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Exceptions\PersistenceException;
use App\Database\MigrationRunner;
use App\Domain\Entities\TranslationOverride;
use App\Domain\Entities\UserThemePreference;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseTranslationOverrideRepository;
use App\Modules\Experience\Infrastructure\Persistence\DatabaseUserThemePreferenceRepository;
use PHPUnit\Framework\TestCase;

final class ThemePreferencesAndOverridesOptimisticLockTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
    }

    public function testUserThemePreferenceConsecutiveUpdatesIncrementVersion(): void
    {
        $repo = new DatabaseUserThemePreferenceRepository($this->entityManager);

        $savedFirst = $repo->savePreferences(42, ['mode' => 'dark'], 'tenant_a', 'default');
        $this->assertTrue($savedFirst);

        $entity = $this->entityManager->findOneBy(UserThemePreference::class, [
            'user_id' => 42,
            'tenant_id' => 'tenant_a',
            'theme_name' => 'default',
        ]);
        $this->assertInstanceOf(UserThemePreference::class, $entity);
        $this->assertSame(1, $entity->version);
        $this->assertSame(['mode' => 'dark'], $repo->getPreferences(42, 'tenant_a', 'default'));

        $this->entityManager->clear();

        $savedSecond = $repo->savePreferences(42, ['density' => 'compact'], 'tenant_a', 'default');
        $this->assertTrue($savedSecond);

        $entityAfterSecond = $this->entityManager->findOneBy(UserThemePreference::class, [
            'user_id' => 42,
            'tenant_id' => 'tenant_a',
            'theme_name' => 'default',
        ]);
        $this->assertInstanceOf(UserThemePreference::class, $entityAfterSecond);
        $this->assertSame(2, $entityAfterSecond->version);
        $this->assertSame(['mode' => 'dark', 'density' => 'compact'], $repo->getPreferences(42, 'tenant_a', 'default'));

        $this->entityManager->clear();

        $savedThird = $repo->savePreferences(42, ['font_scale' => 'large'], 'tenant_a', 'default');
        $this->assertTrue($savedThird);

        $entityAfterThird = $this->entityManager->findOneBy(UserThemePreference::class, [
            'user_id' => 42,
            'tenant_id' => 'tenant_a',
            'theme_name' => 'default',
        ]);
        $this->assertInstanceOf(UserThemePreference::class, $entityAfterThird);
        $this->assertSame(3, $entityAfterThird->version);

        $reset = $repo->resetPreferences(42, 'tenant_a', 'default');
        $this->assertTrue($reset);
        $this->assertSame([], $repo->getPreferences(42, 'tenant_a', 'default'));
    }

    public function testUserThemePreferenceOptimisticLockCollisionThrowsException(): void
    {
        $repo = new DatabaseUserThemePreferenceRepository($this->entityManager);
        $repo->savePreferences(99, ['mode' => 'light'], 'tenant_a', 'default');

        $manager1 = new EntityManager($this->connection);
        $manager2 = new EntityManager($this->connection);

        $entity1 = $manager1->findOneBy(UserThemePreference::class, [
            'user_id' => 99,
            'tenant_id' => 'tenant_a',
            'theme_name' => 'default',
        ]);
        $entity2 = $manager2->findOneBy(UserThemePreference::class, [
            'user_id' => 99,
            'tenant_id' => 'tenant_a',
            'theme_name' => 'default',
        ]);

        $this->assertInstanceOf(UserThemePreference::class, $entity1);
        $this->assertInstanceOf(UserThemePreference::class, $entity2);
        $this->assertSame(1, $entity1->version);
        $this->assertSame(1, $entity2->version);

        $entity1->preferences = (string)json_encode(['mode' => 'dark']);
        $manager1->save($entity1);
        $manager1->flush();

        $this->expectException(PersistenceException::class);
        $entity2->preferences = (string)json_encode(['mode' => 'system']);
        $manager2->save($entity2);
        $manager2->flush();
    }

    public function testTranslationOverrideConsecutiveUpdatesAndCacheInvalidation(): void
    {
        $repo = new DatabaseTranslationOverrideRepository($this->entityManager);

        $savedFirst = $repo->saveOverride('en', 'forum.welcome', 'Hello World', 'default', 'tenant_x', 10);
        $this->assertTrue($savedFirst);

        $entity = $this->entityManager->findOneBy(TranslationOverride::class, [
            'tenant_id' => 'tenant_x',
            'theme_name' => 'default',
            'locale' => 'en',
            'translation_key' => 'forum.welcome',
        ]);
        $this->assertInstanceOf(TranslationOverride::class, $entity);
        $this->assertSame(1, $entity->version);
        $this->assertSame('Hello World', $repo->getOverride('en', 'forum.welcome', 'default', 'tenant_x'));

        $this->entityManager->clear();

        $savedSecond = $repo->saveOverride('en', 'forum.welcome', 'Welcome Explorer', 'default', 'tenant_x', 10);
        $this->assertTrue($savedSecond);

        $entityAfterSecond = $this->entityManager->findOneBy(TranslationOverride::class, [
            'tenant_id' => 'tenant_x',
            'theme_name' => 'default',
            'locale' => 'en',
            'translation_key' => 'forum.welcome',
        ]);
        $this->assertInstanceOf(TranslationOverride::class, $entityAfterSecond);
        $this->assertSame(2, $entityAfterSecond->version);
        $this->assertSame('Welcome Explorer', $repo->getOverride('en', 'forum.welcome', 'default', 'tenant_x'));

        $this->assertNull($repo->getOverride('tr', 'forum.welcome', 'default', 'tenant_x'));
        $this->assertNull($repo->getOverride('en', 'forum.welcome', 'default', 'other_tenant'));

        $deleted = $repo->deleteOverride('en', 'forum.welcome', 'default', 'tenant_x');
        $this->assertTrue($deleted);
        $this->assertNull($repo->getOverride('en', 'forum.welcome', 'default', 'tenant_x'));
    }

    public function testTranslationOverrideOptimisticLockCollisionThrowsException(): void
    {
        $repo = new DatabaseTranslationOverrideRepository($this->entityManager);
        $repo->saveOverride('en', 'btn.submit', 'Submit', 'default', 'tenant_x', 1);

        $manager1 = new EntityManager($this->connection);
        $manager2 = new EntityManager($this->connection);

        $entity1 = $manager1->findOneBy(TranslationOverride::class, [
            'tenant_id' => 'tenant_x',
            'theme_name' => 'default',
            'locale' => 'en',
            'translation_key' => 'btn.submit',
        ]);
        $entity2 = $manager2->findOneBy(TranslationOverride::class, [
            'tenant_id' => 'tenant_x',
            'theme_name' => 'default',
            'locale' => 'en',
            'translation_key' => 'btn.submit',
        ]);

        $this->assertInstanceOf(TranslationOverride::class, $entity1);
        $this->assertInstanceOf(TranslationOverride::class, $entity2);
        $this->assertSame(1, $entity1->version);
        $this->assertSame(1, $entity2->version);

        $entity1->value_text = 'Send';
        $manager1->save($entity1);
        $manager1->flush();

        $this->expectException(PersistenceException::class);
        $entity2->value_text = 'Confirm';
        $manager2->save($entity2);
        $manager2->flush();
    }
}
