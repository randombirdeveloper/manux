<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Cqrs\Commands\LoginUserCommand;
use App\Cqrs\Commands\LoginUserHandler;
use App\Cqrs\Commands\RegisterUserCommand;
use App\Cqrs\Commands\RegisterUserHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Settings\SettingsSchemaManager;
use App\Validation\Validator;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;
use Tests\Support\FakeSessionAuthenticator;

final class UserRegistrationAndLoginHandlerTest extends TestCase
{
    private FakeEntityStore $store;
    private Validator $validator;
    private FakeSessionAuthenticator $session;
    private OutboxDispatcher $outbox;
    private Translator $translator;
    private SettingsSchemaManager $settings;
    private RegisterUserHandler $registerHandler;
    private LoginUserHandler $loginHandler;

    protected function setUp(): void
    {
        $this->store = new FakeEntityStore();
        $this->validator = new Validator($this->store);
        $this->session = new FakeSessionAuthenticator();
        $this->outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));
        $this->translator = new Translator();
        $this->settings = new SettingsSchemaManager();

        $userRepo = new EntityManagerUserRepository($this->store);

        $this->registerHandler = new RegisterUserHandler(
            $userRepo,
            $this->validator,
            $this->settings,
            $this->session,
            $this->outbox,
            $this->translator
        );

        $this->loginHandler = new LoginUserHandler(
            $userRepo,
            $this->validator,
            $this->session
        );
    }

    public function testRegisterValidationThrowsForInvalidInputs(): void
    {
        $this->expectException(ValidationException::class);

        $command = new RegisterUserCommand('ab', 'invalid-email', 'short');
        $this->registerHandler->handle($command);
    }

    public function testRegisterThrowsForDuplicateEmail(): void
    {
        $existing = new User();
        $existing->username = 'existinguser';
        $existing->email = 'test@example.com';
        $existing->password_hash = password_hash('existingpass123', PASSWORD_ARGON2ID);
        $this->store->save($existing);

        $this->expectException(ValidationException::class);

        $command = new RegisterUserCommand('newuser', 'test@example.com', 'password12345');
        $this->registerHandler->handle($command);
    }

    public function testRegisterCreatesUserWithArgon2idDefaultRoleAndSession(): void
    {
        $command = new RegisterUserCommand('<b>validuser</b>', 'valid@example.com', 'SecurePass123!');
        $user = $this->registerHandler->handle($command);

        self::assertNotNull($user->id);
        self::assertSame('&lt;b&gt;validuser&lt;/b&gt;', $user->username);
        self::assertSame('valid@example.com', $user->email);
        self::assertSame(Role::ROLE_MEMBER, $user->role_id);
        self::assertTrue(password_verify('SecurePass123!', $user->password_hash));

        $info = password_get_info($user->password_hash);
        self::assertSame(PASSWORD_ARGON2ID, $info['algo']);

        self::assertTrue($this->session->isAuthenticated());
        self::assertSame($user->id, $this->session->user()?->id);

        $messages = $this->store->findAll(OutboxMessage::class);
        self::assertCount(1, $messages);
        self::assertSame('App\Domain\Events\UserRegisteredEvent', $messages[0]->event_name);
        self::assertStringContainsString('valid@example.com', $messages[0]->payload);
    }

    public function testLoginReturnsNullForInvalidCredentials(): void
    {
        $command = new LoginUserCommand('nonexistent@example.com', 'wrongpassword');
        $result = $this->loginHandler->handle($command);

        self::assertNull($result);
        self::assertFalse($this->session->isAuthenticated());
    }

    public function testLoginSucceedsWithValidCredentialsAndSetsSession(): void
    {
        $user = new User();
        $user->id = 10;
        $user->username = 'loginuser';
        $user->email = 'login@example.com';
        $user->password_hash = password_hash('MySecretPassword123', PASSWORD_ARGON2ID);
        $user->role_id = 1;
        $this->store->save($user);

        $command = new LoginUserCommand('login@example.com', 'MySecretPassword123');
        $result = $this->loginHandler->handle($command);

        self::assertInstanceOf(User::class, $result);
        self::assertSame(10, $result->id);
        self::assertTrue($this->session->isAuthenticated());
        self::assertSame(10, $this->session->user()?->id);
    }

    public function testLoginPerformsLazyRehashFromBcryptToArgon2id(): void
    {
        $user = new User();
        $user->id = 20;
        $user->username = 'legacyuser';
        $user->email = 'legacy@example.com';
        $user->password_hash = password_hash('LegacyPassword123', PASSWORD_BCRYPT);
        $user->role_id = 1;
        $this->store->save($user);

        $command = new LoginUserCommand('legacy@example.com', 'LegacyPassword123');
        $result = $this->loginHandler->handle($command);

        self::assertInstanceOf(User::class, $result);

        $refreshed = $this->store->find(User::class, 20);
        self::assertInstanceOf(User::class, $refreshed);
        $info = password_get_info($refreshed->password_hash);
        self::assertSame(PASSWORD_ARGON2ID, $info['algo']);
        self::assertTrue(password_verify('LegacyPassword123', $refreshed->password_hash));
    }
}
