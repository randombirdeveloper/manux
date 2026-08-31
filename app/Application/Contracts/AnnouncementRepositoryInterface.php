<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface AnnouncementRepositoryInterface
{
    public function getAll(): array;
    public function create(array $data): void;
    public function delete(int $id): void;
    public function updateStatus(int $id, bool $isActive): void;
}
