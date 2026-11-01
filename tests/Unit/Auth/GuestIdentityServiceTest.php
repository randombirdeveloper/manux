<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Auth\GuestIdentityService;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

class GuestIdentityServiceTest extends TestCase
{
    private GuestIdentityService $service;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['guest_nickname']);

        $userRepo = new class () implements UserRepositoryInterface {
            public function find(int $id): ?User
            {
                return null;
            }

            public function findAll(): array
            {
                return [];
            }

            public function findByEmail(string $email): ?User
            {
                return null;
            }

            public function findByUsername(string $username): ?User
            {
                if ($username === 'existing_user') {
                    $u = new User();
                    $u->username = 'existing_user';
                    return $u;
                }
                return null;
            }

            public function findOneBy(array $criteria): ?User
            {
                if (($criteria['username'] ?? null) === 'existing_user') {
                    $u = new User();
                    $u->username = 'existing_user';
                    return $u;
                }
                return null;
            }

            public function save(object $user): void
            {
            }

            public function delete(object $user): void
            {
            }

            public function count(array $criteria = []): int
            {
                return 0;
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return [];
            }
        };

        $this->service = new GuestIdentityService($userRepo, new Translator());
    }

    protected function tearDown(): void
    {
        unset($_SESSION['guest_nickname']);
    }

    public function testTooShortNicknameIsInvalid(): void
    {
        $result = $this->service->validateNickname('ab');
        $this->assertFalse($result->isValid());
        $this->assertNotNull($result->getMessage());
    }

    public function testTooLongNicknameIsInvalid(): void
    {
        $result = $this->service->validateNickname(str_repeat('a', 31));
        $this->assertFalse($result->isValid());
        $this->assertNotNull($result->getMessage());
    }

    public function testInvalidCharactersAreRejected(): void
    {
        $result = $this->service->validateNickname('bad<name>');
        $this->assertFalse($result->isValid());
    }

    public function testExistingUsernameIsRejected(): void
    {
        $result = $this->service->validateNickname('existing_user');
        $this->assertFalse($result->isValid());
    }

    public function testValidNicknamePasses(): void
    {
        $result = $this->service->validateNickname('Guest_123');
        $this->assertTrue($result->isValid());
        $this->assertNull($result->getMessage());
    }

    public function testStoreAndRetrieveStoredNickname(): void
    {
        $this->assertFalse($this->service->hasStoredNickname());
        $this->assertNull($this->service->getStoredNickname());

        $this->service->storeGuestNickname('CoolGuest');
        $this->assertTrue($this->service->hasStoredNickname());
        $this->assertSame('CoolGuest', $this->service->getStoredNickname());

        $this->service->clearStoredNickname();
        $this->assertFalse($this->service->hasStoredNickname());
    }

    public function testResolveFromRequestBodyTakesPrecedence(): void
    {
        $this->service->storeGuestNickname('SessionGuest');
        $resolved = $this->service->resolveGuestNickname(['guest_nickname' => 'BodyGuest']);
        $this->assertSame('BodyGuest', $resolved);

        $fallback = $this->service->resolveGuestNickname([]);
        $this->assertSame('SessionGuest', $fallback);
    }
}
