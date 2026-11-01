<?php

declare(strict_types=1);

namespace App\Application\Admin\Prefixes;

use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\CreateThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\DeleteThreadPrefixHandler;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixCommand;
use App\Cqrs\Commands\ThreadPrefix\UpdateThreadPrefixHandler;
use App\Domain\Entities\Category;
use App\Domain\Entities\Role;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;

final class PrefixAdminService
{
    public function __construct(
        private readonly ThreadPrefixRepositoryInterface $prefixes,
        private readonly CategoryRepositoryInterface $categories,
        private readonly RoleRepositoryInterface $roles
    ) {
    }

    public function getAll(): array
    {
        return $this->prefixes->findAll();
    }

    public function findById(int $id): ?ThreadPrefix
    {
        $prefix = $this->prefixes->find($id);
        return $prefix instanceof ThreadPrefix ? $prefix : null;
    }

    public function getCategoryIds(int $prefixId): array
    {
        return $this->prefixes->getCategoryIds($prefixId);
    }

    public function getRoleIds(int $prefixId): array
    {
        return $this->prefixes->getRoleIds($prefixId);
    }

    public function getAllCategories(): array
    {
        return $this->categories->findAll();
    }

    public function getAllRoles(): array
    {
        return $this->roles->findAll();
    }

    public function create(array $data): void
    {
        $catIds = isset($data['categories']) ? (is_array($data['categories']) ? $data['categories'] : [(int)$data['categories']]) : [];
        $roleIds = isset($data['roles']) ? (is_array($data['roles']) ? $data['roles'] : [(int)$data['roles']]) : [];

        $cmd = new CreateThreadPrefixCommand(
            name: trim((string)($data['name'] ?? '')),
            bgColor: (string)($data['bg_color'] ?? '#6366F1'),
            textColor: (string)($data['text_color'] ?? '#FFFFFF'),
            icon: !empty($data['icon']) ? (string)$data['icon'] : null,
            cssClass: !empty($data['css_class']) ? (string)$data['css_class'] : null,
            isActive: !empty($data['is_active']),
            autoLock: !empty($data['auto_lock']),
            autoPin: !empty($data['auto_pin']),
            orderNum: (int)($data['order_num'] ?? 0),
            categoryIds: array_map('intval', $catIds),
            roleIds: array_map('intval', $roleIds)
        );

        $handler = new CreateThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);
    }

    public function update(int $id, array $data): void
    {
        $catIds = isset($data['categories']) ? (is_array($data['categories']) ? $data['categories'] : [(int)$data['categories']]) : [];
        $roleIds = isset($data['roles']) ? (is_array($data['roles']) ? $data['roles'] : [(int)$data['roles']]) : [];

        $cmd = new UpdateThreadPrefixCommand(
            id: $id,
            name: trim((string)($data['name'] ?? '')),
            bgColor: (string)($data['bg_color'] ?? '#6366F1'),
            textColor: (string)($data['text_color'] ?? '#FFFFFF'),
            icon: !empty($data['icon']) ? (string)$data['icon'] : null,
            cssClass: !empty($data['css_class']) ? (string)$data['css_class'] : null,
            isActive: !empty($data['is_active']),
            autoLock: !empty($data['auto_lock']),
            autoPin: !empty($data['auto_pin']),
            orderNum: (int)($data['order_num'] ?? 0),
            categoryIds: array_map('intval', $catIds),
            roleIds: array_map('intval', $roleIds)
        );

        $handler = new UpdateThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);
    }

    public function delete(int $id): void
    {
        $cmd = new DeleteThreadPrefixCommand($id);
        $handler = new DeleteThreadPrefixHandler($this->prefixes);
        $handler->handle($cmd);
    }

    public function bulkAction(string $action, array $ids): void
    {
        foreach ($ids as $rawId) {
            $prefix = $this->prefixes->find((int)$rawId);
            if (!$prefix instanceof ThreadPrefix) {
                continue;
            }
            if ($action === 'activate') {
                $prefix->is_active = true;
                $this->prefixes->save($prefix);
            } elseif ($action === 'deactivate') {
                $prefix->is_active = false;
                $this->prefixes->save($prefix);
            } elseif ($action === 'trash' || $action === 'delete') {
                $cmd = new DeleteThreadPrefixCommand((int)$rawId);
                $handler = new DeleteThreadPrefixHandler($this->prefixes);
                $handler->handle($cmd);
            }
        }
    }
}
