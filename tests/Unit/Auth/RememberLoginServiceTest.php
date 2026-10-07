<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Auth\RememberLoginService;
use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;
use PHPUnit\Framework\TestCase;

class RememberLoginServiceTest extends TestCase
{
    private RememberLoginTokenRepositoryInterface $repository;
    private RememberLoginService $service;
    private array $storage = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = [];

        $this->repository = new class ($this->storage) implements RememberLoginTokenRepositoryInterface {
            public function __construct(private array &$storage)
            {
            }

            public function createToken(int $userId, string $selector, string $secretHash, int $ttlSeconds, ?string $userAgent, ?string $ipAddress): void
            {
                $this->storage[$selector] = [
                    'id' => count($this->storage) + 1,
                    'user_id' => $userId,
                    'selector' => $selector,
                    'secret_hash' => $secretHash,
                    'expires_at' => date('Y-m-d H:i:s', time() + $ttlSeconds),
                    'user_agent' => $userAgent,
                    'ip_address' => $ipAddress,
                ];
            }

            public function findBySelector(string $selector): ?array
            {
                return $this->storage[$selector] ?? null;
            }

            public function updateToken(int $id, string $newSecretHash, int $ttlSeconds): void
            {
                foreach ($this->storage as &$item) {
                    if ($item['id'] === $id) {
                        $item['secret_hash'] = $newSecretHash;
                        $item['expires_at'] = date('Y-m-d H:i:s', time() + $ttlSeconds);
                    }
                }
            }

            public function deleteBySelector(string $selector): void
            {
                unset($this->storage[$selector]);
            }

            public function deleteByUserId(int $userId): void
            {
                foreach ($this->storage as $selector => $item) {
                    if ($item['user_id'] === $userId) {
                        unset($this->storage[$selector]);
                    }
                }
            }
        };

        $this->service = new RememberLoginService($this->repository);
    }

    public function testCreateRememberToken(): void
    {
        $cookieValue = $this->service->createRememberToken(42, 'PHPUnit', '127.0.0.1');
        $this->assertNotEmpty($cookieValue);
        $this->assertStringContainsString(':', $cookieValue);

        [$selector, $secret] = explode(':', $cookieValue, 2);
        $found = $this->repository->findBySelector($selector);
        $this->assertNotNull($found);
        $this->assertSame(42, $found['user_id']);
        $this->assertSame(hash('sha256', $secret), $found['secret_hash']);
    }

    public function testRestoreFromValidTokenRotatesSecret(): void
    {
        $cookieValue = $this->service->createRememberToken(99, 'PHPUnit', '127.0.0.1');
        [$selector, $oldSecret] = explode(':', $cookieValue, 2);
        $oldRecord = $this->repository->findBySelector($selector);

        $userId = $this->service->validateAndRotateToken($cookieValue);
        $this->assertSame(99, $userId);

        $newRecord = $this->repository->findBySelector($selector);
        $this->assertNotSame($oldRecord['secret_hash'], $newRecord['secret_hash']);
    }

    public function testRestoreFromInvalidSecretFails(): void
    {
        $cookieValue = $this->service->createRememberToken(10, 'PHPUnit', '127.0.0.1');
        [$selector] = explode(':', $cookieValue, 2);

        $badCookie = $selector . ':' . bin2hex(random_bytes(32));
        $userId = $this->service->validateAndRotateToken($badCookie);
        $this->assertNull($userId);
    }

    public function testRevokeUserTokens(): void
    {
        $this->service->createRememberToken(5, 'PHPUnit', '127.0.0.1');
        $this->service->createRememberToken(5, 'PHPUnit', '127.0.0.1');
        $this->service->createRememberToken(8, 'PHPUnit', '127.0.0.1');

        $this->service->revokeAllForUser(5);

        $this->assertNull($this->service->validateAndRotateToken('any'));
        $count = 0;
        foreach ($this->storage as $item) {
            if ($item['user_id'] === 5) {
                $count++;
            }
        }
        $this->assertSame(0, $count);
    }
}
