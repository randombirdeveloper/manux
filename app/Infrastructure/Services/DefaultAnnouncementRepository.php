<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AnnouncementRepositoryInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Announcement;
use Throwable;

class DefaultAnnouncementRepository implements AnnouncementRepositoryInterface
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

    public function getAll(): array
    {
        try {
            $entities = $this->entityStore->findAll(Announcement::class, [], ['id' => 'DESC']);
            return array_map(static fn (Announcement $a): array => (array)$a, $entities);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function create(array $data): void
    {
        $title = trim((string)($data['title'] ?? ''));
        $content = trim((string)($data['content'] ?? ''));
        $type = trim((string)($data['type'] ?? 'info'));
        $audience = trim((string)($data['target_audience'] ?? 'all'));
        $dismissable = !empty($data['is_dismissable']) ? 1 : 0;
        $active = !empty($data['is_active']) ? 1 : 0;

        if ($title === '' || $content === '') {
            return;
        }

        try {
            $announcement = new Announcement();
            $announcement->title = $title;
            $announcement->content = $content;
            $announcement->type = $type;
            $announcement->target_audience = $audience;
            $announcement->is_dismissable = $dismissable;
            $announcement->is_active = $active;
            $announcement->start_date = isset($data['start_date']) ? (string)$data['start_date'] : null;
            $announcement->end_date = isset($data['end_date']) ? (string)$data['end_date'] : null;
            $announcement->created_at = date('Y-m-d H:i:s');
            $this->entityStore->save($announcement);
        } catch (Throwable $e) {
            $saved = false;
        }
    }

    public function delete(int $id): void
    {
        try {
            $announcement = $this->entityStore->find(Announcement::class, $id);
            if ($announcement !== null) {
                $this->entityStore->delete($announcement);
            }
        } catch (Throwable $e) {
            $deleted = false;
        }
    }

    public function updateStatus(int $id, bool $isActive): void
    {
        try {
            $announcement = $this->entityStore->find(Announcement::class, $id);
            if ($announcement instanceof Announcement) {
                $announcement->is_active = $isActive ? 1 : 0;
                $this->entityStore->save($announcement);
            }
        } catch (Throwable $e) {
            $updated = false;
        }
    }
}
