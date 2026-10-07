<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Token\CreateTokenCommand;
use App\Cqrs\Commands\Token\CreateTokenHandler;
use App\Cqrs\Commands\Token\RevokeTokenCommand;
use App\Cqrs\Commands\Token\RevokeTokenHandler;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Repositories\TokenRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsTokenCommandHandlerTest extends TestCase
{
    private TokenRepositoryInterface $tokenRepo;

    protected function setUp(): void
    {
        $this->tokenRepo = new class () implements TokenRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?PersonalAccessTokenEntity
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values($this->items);
            }

            public function findOneBy(array $criteria): ?PersonalAccessTokenEntity
            {
                $results = $this->findAll();
                return $results[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof PersonalAccessTokenEntity);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof PersonalAccessTokenEntity);
                unset($this->items[$entity->id]);
            }

            public function findByTokenHash(string $tokenHash): ?PersonalAccessTokenEntity
            {
                foreach ($this->items as $item) {
                    if ($item->token_hash === $tokenHash) {
                        return $item;
                    }
                }
                return null;
            }

            public function findActiveByUser(int $userId): array
            {
                return array_values(array_filter($this->items, fn (PersonalAccessTokenEntity $t) => $t->user_id === $userId && $t->revoked_at === null));
            }

            public function revokeAllForUser(int $userId): int
            {
                $count = 0;
                foreach ($this->items as $item) {
                    if ($item->user_id === $userId && $item->revoked_at === null) {
                        $item->revoked_at = date('Y-m-d H:i:s');
                        $count++;
                    }
                }
                return $count;
            }
        };
    }

    public function testCreateTokenSuccessfully(): void
    {
        $handler = new CreateTokenHandler($this->tokenRepo);
        $result = $handler->handle(new CreateTokenCommand(1, 'API Mobile Key', ['read', 'write']));

        $this->assertIsArray($result);
        $this->assertArrayHasKey('token', $result);
        $this->assertArrayHasKey('plain_token', $result);
        $this->assertInstanceOf(PersonalAccessTokenEntity::class, $result['token']);
        $this->assertNotEmpty($result['plain_token']);
        $this->assertSame(hash('sha256', $result['plain_token']), $result['token']->token_hash);
    }

    public function testCreateTokenValidationFailure(): void
    {
        $handler = new CreateTokenHandler($this->tokenRepo);

        $this->expectException(ValidationException::class);
        $handler->handle(new CreateTokenCommand(0, ''));
    }

    public function testRevokeTokenSuccessfully(): void
    {
        $createHandler = new CreateTokenHandler($this->tokenRepo);
        $result = $createHandler->handle(new CreateTokenCommand(1, 'Temporary Token'));
        $tokenId = (int)$result['token']->id;

        $revokeHandler = new RevokeTokenHandler($this->tokenRepo);
        $revoked = $revokeHandler->handle(new RevokeTokenCommand($tokenId));

        $this->assertTrue($revoked);
        $token = $this->tokenRepo->find($tokenId);
        $this->assertNotNull($token->revoked_at);
    }

    public function testRevokeNonExistentTokenThrowsNotFound(): void
    {
        $revokeHandler = new RevokeTokenHandler($this->tokenRepo);

        $this->expectException(NotFoundException::class);
        $revokeHandler->handle(new RevokeTokenCommand(9999));
    }
}
