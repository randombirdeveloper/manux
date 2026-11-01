<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Auth\EmailChangeService;
use App\Domain\Entities\PendingEmailChange;
use App\Domain\Entities\User;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use App\Notifications\MailerInterface;
use App\Settings\SettingsSchemaManager;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class EmailChangeServiceTest extends TestCase
{
    private PendingEmailChangeRepositoryInterface $pendingRepo;
    private UserRepositoryInterface $userRepo;
    private SettingsSchemaManager $settingsManager;
    private MailerInterface $mailer;
    private Translator $translator;
    private EmailChangeService $service;

    private array $users = [];
    private array $pendingRecords = [];
    private array $settings = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->users = [];
        $this->pendingRecords = [];
        $this->settings = [
            'email_change_verification_required' => true,
        ];

        $user = new User();
        $user->id = 10;
        $user->username = 'alex';
        $user->email = 'alex@example.com';
        $user->password_hash = password_hash('Secret123!', PASSWORD_BCRYPT);
        $user->version = 1;
        $this->users[10] = $user;

        $otherUser = new User();
        $otherUser->id = 20;
        $otherUser->username = 'bob';
        $otherUser->email = 'bob@example.com';
        $otherUser->password_hash = password_hash('Secret123!', PASSWORD_BCRYPT);
        $otherUser->version = 1;
        $this->users[20] = $otherUser;

        $this->userRepo = $this->createMock(UserRepositoryInterface::class);
        $this->userRepo->method('find')->willReturnCallback(fn ($id) => $this->users[$id] ?? null);
        $this->userRepo->method('findByEmail')->willReturnCallback(function ($email) {
            foreach ($this->users as $u) {
                if (strtolower($u->email) === strtolower($email)) {
                    return $u;
                }
            }
            return null;
        });
        $this->userRepo->method('save')->willReturnCallback(function (User $u) {
            $this->users[$u->id] = $u;
            return true;
        });

        $this->pendingRepo = new class ($this->pendingRecords) implements PendingEmailChangeRepositoryInterface {
            public function __construct(private array &$records)
            {
            }

            public function find(int $id): ?object
            {
                return $this->records[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->records);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->records);
            }

            public function findOneBy(array $criteria): ?object
            {
                foreach ($this->records as $r) {
                    return $r;
                }
                return null;
            }

            public function save(object $entity): void
            {
                if ($entity instanceof PendingEmailChange) {
                    if (empty($entity->id)) {
                        $entity->id = count($this->records) + 1;
                    }
                    $this->records[$entity->id] = $entity;
                }
            }

            public function delete(object $entity): void
            {
                if ($entity instanceof PendingEmailChange && isset($entity->id)) {
                    unset($this->records[$entity->id]);
                }
            }

            public function findActiveByUserId(int $userId): ?PendingEmailChange
            {
                foreach ($this->records as $r) {
                    if ((int)$r->user_id === $userId && $r->isValid()) {
                        return $r;
                    }
                }
                return null;
            }

            public function findByTokenHash(string $tokenHash): ?PendingEmailChange
            {
                foreach ($this->records as $r) {
                    if ($r->token_hash === $tokenHash) {
                        return $r;
                    }
                }
                return null;
            }

            public function invalidatePreviousForUser(int $userId): void
            {
                foreach ($this->records as $r) {
                    if ((int)$r->user_id === $userId && $r->used_at === null) {
                        $r->used_at = date('Y-m-d H:i:s');
                    }
                }
            }

            public function markAsUsed(int $id): bool
            {
                if (isset($this->records[$id])) {
                    $this->records[$id]->used_at = date('Y-m-d H:i:s');
                    return true;
                }
                return false;
            }
        };

        $this->settingsManager = $this->createMock(SettingsSchemaManager::class);
        $this->settingsManager->method('getSetting')->willReturnCallback(fn ($k, $d) => $this->settings[$k] ?? $d);

        $this->mailer = $this->createMock(MailerInterface::class);
        $this->mailer->method('send')->willReturn(true);

        $this->translator = new Translator('en', __DIR__ . '/../../../lang');

        $this->service = new EmailChangeService(
            pendingRepo: $this->pendingRepo,
            userRepo: $this->userRepo,
            mailer: $this->mailer,
            translator: $this->translator,
            settings: $this->settingsManager
        );
    }

    public function testRequestFailsWithWrongPassword(): void
    {
        $res = $this->service->requestEmailChange($this->users[10], 'newalex@example.com', 'wrongpassword');
        $this->assertFalse($res['success']);
    }

    public function testRequestFailsWithSameEmail(): void
    {
        $res = $this->service->requestEmailChange($this->users[10], 'alex@example.com', 'Secret123!');
        $this->assertFalse($res['success']);
    }

    public function testRequestFailsWithAlreadyUsedEmail(): void
    {
        $res = $this->service->requestEmailChange($this->users[10], 'bob@example.com', 'Secret123!');
        $this->assertFalse($res['success']);
    }

    public function testImmediateUpdateWhenVerificationNotRequired(): void
    {
        $this->settings['email_change_verification_required'] = false;

        $res = $this->service->requestEmailChange($this->users[10], 'newalex@example.com', 'Secret123!');
        $this->assertTrue($res['success']);
        $this->assertSame('updated', $res['status']);
        $this->assertSame('newalex@example.com', $this->users[10]->email);
    }

    public function testVerificationFlowWhenRequired(): void
    {
        $this->settings['email_change_verification_required'] = true;

        $res = $this->service->requestEmailChange($this->users[10], 'newalex@example.com', 'Secret123!');
        $this->assertTrue($res['success']);
        $this->assertSame('pending', $res['status']);
        $this->assertSame('alex@example.com', $this->users[10]->email);

        $activePending = $this->service->getActivePendingChange(10);
        $this->assertInstanceOf(PendingEmailChange::class, $activePending);
        $this->assertSame('newalex@example.com', $activePending->new_email);

        $reflection = new \ReflectionProperty(PendingEmailChange::class, 'token_hash');
        $tokenHash = $activePending->token_hash;
        $this->assertNotEmpty($tokenHash);
    }

    public function testResendCooldownEnforcement(): void
    {
        $this->settings['email_change_verification_required'] = true;
        $this->service->requestEmailChange($this->users[10], 'newalex@example.com', 'Secret123!');

        $resend = $this->service->resendConfirmation($this->users[10]);
        $this->assertFalse($resend['success']);
    }

    public function testCancelPendingChange(): void
    {
        $this->settings['email_change_verification_required'] = true;
        $this->service->requestEmailChange($this->users[10], 'newalex@example.com', 'Secret123!');

        $cancel = $this->service->cancelPendingChange(10);
        $this->assertTrue($cancel['success']);

        $active = $this->service->getActivePendingChange(10);
        $this->assertNull($active);
    }
}
