<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

interface WebhookRepositoryInterface
{
    public function find(int $id): ?object;

    public function findByEvent(string $eventType): array;

    public function findAll(): array;

    public function save(object $webhook): void;

    public function delete(object $webhook): void;
}
