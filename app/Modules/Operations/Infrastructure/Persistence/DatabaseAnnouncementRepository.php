<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Announcement;
use App\Modules\Operations\Domain\Repository\AnnouncementRepositoryInterface;

class DatabaseAnnouncementRepository implements AnnouncementRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function find(int $id): ?object
    {
        $result = $this->entityStore->find(Announcement::class, $id);
        return $result instanceof Announcement ? $result : null;
    }

    public function all(): array
    {
        return $this->entityStore->findBy(Announcement::class, [], ['id' => 'DESC']);
    }

    public function getActiveAnnouncements(): array
    {
        return $this->entityStore->findBy(
            Announcement::class,
            ['is_active' => 1],
            ['id' => 'DESC']
        );
    }

    public function create(array $data): object
    {
        $announcement = new Announcement();
        $announcement->title = (string)($data['title'] ?? '');
        $announcement->content = (string)($data['content'] ?? '');
        $announcement->type = (string)($data['type'] ?? 'info');
        $announcement->is_active = !empty($data['is_active']) ? 1 : 0;
        $announcement->created_at = (string)($data['created_at'] ?? date('Y-m-d H:i:s'));
        $announcement->updated_at = (string)($data['updated_at'] ?? date('Y-m-d H:i:s'));

        $this->entityStore->save($announcement);
        return $announcement;
    }

    public function update(int $id, array $data): bool
    {
        $announcement = $this->find($id);
        if (!$announcement instanceof Announcement) {
            return false;
        }

        if (isset($data['title'])) {
            $announcement->title = (string)$data['title'];
        }
        if (isset($data['content'])) {
            $announcement->content = (string)$data['content'];
        }
        if (isset($data['type'])) {
            $announcement->type = (string)$data['type'];
        }
        if (array_key_exists('is_active', $data)) {
            $announcement->is_active = !empty($data['is_active']) ? 1 : 0;
        }
        $announcement->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($announcement);
        return true;
    }

    public function delete(int $id): bool
    {
        $announcement = $this->find($id);
        if (!$announcement instanceof Announcement) {
            return false;
        }

        $this->entityStore->delete($announcement);
        return true;
    }
}
