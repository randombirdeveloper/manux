<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Webhook;

interface WebhookRepositoryInterface
{
    public function findAll(): array;

    public function findActiveByEvent(string $event): array;

    public function findById(int $id): ?Webhook;

    public function save(Webhook $webhook): void;

    public function delete(Webhook $webhook): void;
}
