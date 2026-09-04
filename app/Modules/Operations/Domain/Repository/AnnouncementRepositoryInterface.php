<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

interface AnnouncementRepositoryInterface
{
    public function find(int $id): ?object;

    public function all(): array;

    public function getActiveAnnouncements(): array;

    public function create(array $data): object;

    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}
