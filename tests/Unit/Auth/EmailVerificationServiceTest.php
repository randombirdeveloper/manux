<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Auth\EmailVerificationService;
use App\Domain\Entities\User;
use App\Domain\Enums\UserStatus;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use PHPUnit\Framework\TestCase;

class EmailVerificationServiceTest extends TestCase
{
    private EmailVerificationTokenRepositoryInterface $tokenRepository;
    private UserRepositoryInterface $userRepository;
    private EmailVerificationService $service;
    private array $tokens = [];
    private array $users = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tokens = [];
        $this->users = [];

        $this->tokenRepository = new class ($this->tokens) implements EmailVerificationTokenRepositoryInterface {
            public function __construct(private array &$tokens)
            {
            }

            public function createToken(int $userId, string $tokenHash, int $ttlSeconds = 86400): void
            {
                $expiresAt = (new \DateTimeImmutable())->modify("+{$ttlSeconds} seconds");
                $this->tokens[$tokenHash] = [
                    'id' => count($this->tokens) + 1,
                    'user_id' => $userId,
                    'token_hash' => $tokenHash,
                    'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                    'consumed_at' => null,
                    'created_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s'),
                ];
            }

            public function findByTokenHash(string $tokenHash): ?array
            {
                return $this->tokens[$tokenHash] ?? null;
            }

            public function markAsUsed(int $id): void
            {
                foreach ($this->tokens as &$t) {
                    if ($t['id'] === $id) {
                        $t['consumed_at'] = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
                    }
                }
            }

            public function invalidateUnusedForUser(int $userId): void
            {
                foreach ($this->tokens as &$t) {
                    if ($t['user_id'] === $userId && empty($t['consumed_at'])) {
                        $t['consumed_at'] = (new \DateTimeImmutable())->format('Y-m-d H:i:s');
                    }
                }
            }
        };

        $user = new User();
        $user->id = 1;
        $user->username = 'testverified';
        $user->email = 'testverified@example.com';
        $user->password_hash = 'hash';
        $user->is_active = true;
        $user->status = UserStatus::ACTIVE->value;
        $this->users[1] = $user;

        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->userRepository->method('find')->willReturnCallback(function ($id) {
            return $this->users[$id] ?? null;
        });

        $translator = new Translator(__DIR__ . '/../../../app/Modules/IdentityAccess/Resources/lang', 'tr');
        $this->service = new EmailVerificationService($this->tokenRepository, $this->userRepository, null, $translator);
    }

    public function testGenerateTokenAndValidate(): void
    {
        $rawToken = $this->service->generateToken($this->users[1]);
        $this->assertNotEmpty($rawToken);

        $viewCheck = $this->service->verifyTokenForView($rawToken);
        $this->assertSame('valid', $viewCheck['status']);
        $this->assertInstanceOf(User::class, $viewCheck['user']);

        $consumeCheck = $this->service->confirmVerification($rawToken);
        $this->assertSame('success', $consumeCheck['status']);

        $reConsume = $this->service->confirmVerification($rawToken);
        $this->assertSame('already_verified', $reConsume['status']);
    }

    public function testInvalidTokenReturnsStatus(): void
    {
        $viewCheck = $this->service->verifyTokenForView('invalid-token');
        $this->assertSame('expired_or_invalid', $viewCheck['status']);
    }

    public function testCooldownEnforcement(): void
    {
        $this->service->generateToken($this->users[1]);
        $this->assertFalse($this->service->canResend(1));
        $this->assertGreaterThan(0, $this->service->getCooldownRemaining(1));
    }
}
