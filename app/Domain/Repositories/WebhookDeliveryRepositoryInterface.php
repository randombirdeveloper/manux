<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface WebhookDeliveryRepositoryInterface
{
    public function findByWebhook(int $webhookId, int $limit = 50): array;

    public function save(object $delivery): void;
}
