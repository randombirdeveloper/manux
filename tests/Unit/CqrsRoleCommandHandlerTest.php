<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cqrs\Commands\Role\CreateRoleCommand;
use App\Cqrs\Commands\Role\CreateRoleHandler;
use App\Cqrs\Commands\Role\DeleteRoleCommand;
use App\Cqrs\Commands\Role\DeleteRoleHandler;
use App\Cqrs\Commands\Role\UpdateRoleCommand;
use App\Cqrs\Commands\Role\UpdateRoleHandler;
use App\Domain\Entities\Role;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

class CqrsRoleCommandHandlerTest extends TestCase
{
    private RoleRepositoryInterface $roleRepo;

    protected function setUp(): void
    {
        $this->roleRepo = new class () implements RoleRepositoryInterface {
            public array $items = [];
            private int $autoId = 1;

            public function find(int $id): ?Role
            {
                return $this->items[$id] ?? null;
            }

            public function findAll(): array
            {
                return array_values($this->items);
            }

            public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
            {
                return array_values(array_filter($this->items, function (Role $r) use ($criteria) {
                    foreach ($criteria as $k => $v) {
                        if (($r->$k ?? null) !== $v) {
                            return false;
                        }
                    }
                    return true;
                }));
            }

            public function findOneBy(array $criteria): ?Role
            {
                $results = $this->findBy($criteria);
                return $results[0] ?? null;
            }

            public function save(object $entity): void
            {
                assert($entity instanceof Role);
                if ($entity->id === null) {
                    $entity->id = $this->autoId++;
                }
                $this->items[$entity->id] = $entity;
            }

            public function delete(object $entity): void
            {
                assert($entity instanceof Role);
                unset($this->items[$entity->id]);
            }

            public function findByCode(string $code): ?Role
            {
                return $this->findOneBy(['code' => $code]);
            }

            public function findSystemRoles(): array
            {
                return $this->findBy(['is_system' => true]);
            }

            public function findDefaultRole(): ?Role
            {
                return $this->findOneBy(['is_default' => true]);
            }
        };
    }

    public function testCreateRoleSuccessfully(): void
    {
        $handler = new CreateRoleHandler($this->roleRepo);
        $command = new CreateRoleCommand('VIP Member', 'vip_member', 'VIP role description', false);

        $role = $handler->handle($command);

        $this->assertInstanceOf(Role::class, $role);
        $this->assertSame('VIP Member', $role->name);
        $this->assertSame('vip_member', $role->code);
        $this->assertSame('vip-member', $role->slug);
        $this->assertFalse($role->is_system);
        $this->assertNotNull($role->id);
    }

    public function testCreateRoleDuplicateCodeThrowsValidationException(): void
    {
        $handler = new CreateRoleHandler($this->roleRepo);
        $command1 = new CreateRoleCommand('Admin', 'admin');
        $handler->handle($command1);

        $command2 = new CreateRoleCommand('Admin 2', 'admin');
        $this->expectException(ValidationException::class);
        $handler->handle($command2);
    }

    public function testCreateRoleShortNameThrowsValidationException(): void
    {
        $handler = new CreateRoleHandler($this->roleRepo);
        $command = new CreateRoleCommand('A', 'a');

        $this->expectException(ValidationException::class);
        $handler->handle($command);
    }

    public function testUpdateRoleSuccessfully(): void
    {
        $createHandler = new CreateRoleHandler($this->roleRepo);
        $role = $createHandler->handle(new CreateRoleCommand('Tester', 'tester'));

        $updateHandler = new UpdateRoleHandler($this->roleRepo);
        $updated = $updateHandler->handle(new UpdateRoleCommand((int)$role->id, 'Senior Tester', 'Updated desc'));

        $this->assertSame('Senior Tester', $updated->name);
        $this->assertSame('senior-tester', $updated->slug);
        $this->assertSame('Updated desc', $updated->description);
    }

    public function testUpdateNonExistentRoleThrowsNotFound(): void
    {
        $updateHandler = new UpdateRoleHandler($this->roleRepo);

        $this->expectException(NotFoundException::class);
        $updateHandler->handle(new UpdateRoleCommand(999, 'Non Existent'));
    }

    public function testDeleteRoleSuccessfully(): void
    {
        $createHandler = new CreateRoleHandler($this->roleRepo);
        $role = $createHandler->handle(new CreateRoleCommand('Temporary', 'temp', null, false));

        $deleteHandler = new DeleteRoleHandler($this->roleRepo);
        $result = $deleteHandler->handle(new DeleteRoleCommand((int)$role->id));

        $this->assertTrue($result);
        $this->assertNull($this->roleRepo->find((int)$role->id));
    }

    public function testDeleteSystemRoleThrowsForbiddenException(): void
    {
        $createHandler = new CreateRoleHandler($this->roleRepo);
        $role = $createHandler->handle(new CreateRoleCommand('Super Admin', 'super_admin', null, true));

        $deleteHandler = new DeleteRoleHandler($this->roleRepo);

        $this->expectException(ForbiddenException::class);
        $deleteHandler->handle(new DeleteRoleCommand((int)$role->id));
    }
}
