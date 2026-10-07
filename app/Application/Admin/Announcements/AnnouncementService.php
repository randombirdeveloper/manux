<?php

declare(strict_types=1);

namespace App\Application\Admin\Announcements;

use App\Application\Contracts\AnnouncementRepositoryInterface;

final class AnnouncementService
{
    public function __construct(
        private readonly AnnouncementRepositoryInterface $announcementRepo
    ) {
    }

    public function getAll(): array
    {
        return $this->announcementRepo->getAll();
    }

    public function create(array $data): void
    {
        $this->announcementRepo->create($data);
    }

    public function delete(int $id): void
    {
        $this->announcementRepo->delete($id);
    }

    public function bulkAction(string $action, array $ids): void
    {
        foreach ($ids as $rawId) {
            $id = (int)$rawId;
            if ($action === 'activate') {
                $this->announcementRepo->updateStatus($id, true);
            } elseif ($action === 'deactivate') {
                $this->announcementRepo->updateStatus($id, false);
            } elseif ($action === 'trash' || $action === 'delete') {
                $this->announcementRepo->delete($id);
            }
        }
    }
}
