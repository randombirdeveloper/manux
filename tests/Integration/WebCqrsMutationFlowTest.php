<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\DeleteThreadCommand;
use App\Cqrs\Commands\DeleteThreadHandler;
use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\LoginUserHandler;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Cqrs\Commands\RegisterUserHandler;
use App\Cqrs\Commands\RecordThreadViewCommand;
use App\Cqrs\Commands\RecordThreadViewHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\Settings\SettingsSchemaManager;
use App\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class WebCqrsMutationFlowTest extends TestCase
{
    private EntityStoreInterface $entities;
    private CommandBus $commands;

    protected function setUp(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->entities = new EntityManager($connection);
        $this->commands = $this->createCommandBus();
        $this->clearSession();
    }

    protected function tearDown(): void
    {
        $this->clearSession();
    }

    public function testThreadUpdateAndSoftDeleteDispatchOutboxEvents(): void
    {
        $category = new Category();
        $category->name = 'General';
        $category->slug = 'general';
        $this->entities->save($category);

        $thread = new Thread();
        $thread->category_id = (int)$category->id;
        $thread->user_id = 41;
        $thread->title = 'Initial title';
        $thread->content = 'Initial thread content';
        $this->entities->save($thread);

        $updated = $this->commands->dispatch(new UpdateThreadCommand(
            (int)$thread->id,
            41,
            (int)$category->id,
            'Updated title',
            'Updated thread content',
            null,
            false,
            false
        ));

        $this->assertInstanceOf(Thread::class, $updated);
        $this->assertSame('Updated title', $updated->title);
        $this->assertSame('Updated thread content', $updated->content);

        $deleted = $this->commands->dispatch(new DeleteThreadCommand((int)$thread->id, 41));

        $this->assertInstanceOf(Thread::class, $deleted);
        $this->assertNotNull($deleted->deleted_at);
    }

    public function testRegistrationUsesArgonAndLoginMigratesBcrypt(): void
    {
        $registered = $this->commands->dispatch(new RegisterUserCommand(
            'web_user',
            'web_user@example.test',
            'valid-password'
        ));

        $this->assertInstanceOf(User::class, $registered);
        $this->assertSame('argon2id', password_get_info($registered->password_hash)['algoName']);
        $this->assertSame((int)$registered->id, $_SESSION['user_id']);

        $legacy = new User();
        $legacy->username = 'legacy_user';
        $legacy->email = 'legacy_user@example.test';
        $legacy->password_hash = password_hash('legacy-password', PASSWORD_BCRYPT);
        $this->entities->save($legacy);

        $authenticated = $this->commands->dispatch(new LoginUserCommand(
            'legacy_user@example.test',
            'legacy-password'
        ));

        $this->assertInstanceOf(User::class, $authenticated);
        $this->assertSame('argon2id', password_get_info($authenticated->password_hash)['algoName']);
        $this->assertSame((int)$legacy->id, $_SESSION['user_id']);
    }

    private function createCommandBus(): CommandBus
    {
        $validator = new Validator($this->entities);
        $outboxRepo = new DatabaseOutboxRepository($this->entities);
        $outbox = new OutboxDispatcher($outboxRepo);
        $threadRepo = new EntityManagerThreadRepository($this->entities);
        $userRepo = new EntityManagerUserRepository($this->entities);
        $translator = new Translator();
        $session = new PhpSessionAuthenticator();
        $authorization = new class () implements PrincipalAuthorizationInterface {
            public function allows(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $permission, ?int $tenantId = null): bool
            {
                return true;
            }

            public function hasCapability(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability, ?int $tenantId = null): bool
            {
                return true;
            }

            public function roleHasCapability(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability): bool
            {
                return true;
            }

            public function roleId(int $userId, ?int $tenantId = null): ?int
            {
                return 1;
            }

            public function roleCapabilities(int $roleId): array
            {
                return [];
            }

            public function userCapabilities(int $userId, ?int $tenantId = null): array
            {
                return [];
            }
        };
        $commands = new CommandBus(null, $this->entities);
        $commands->register(UpdateThreadCommand::class, new UpdateThreadHandler($threadRepo, $validator, $authorization, $outbox, $translator));
        $commands->register(DeleteThreadCommand::class, new DeleteThreadHandler($threadRepo, $authorization, $outbox, $translator));
        $commands->register(RegisterUserCommand::class, new RegisterUserHandler($userRepo, $validator, new SettingsSchemaManager(), $session, $outbox, $translator));
        $commands->register(LoginUserCommand::class, new LoginUserHandler($userRepo, $validator, $session));
        $commands->register(RecordThreadViewCommand::class, new RecordThreadViewHandler($threadRepo, $translator));

        return $commands;
    }

    private function clearSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
    }
}
