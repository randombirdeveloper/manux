<?php

declare(strict_types=1);

namespace App\Application\Admin\Webhooks;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Webhook;

final class WebhookQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getAllWebhooks(): array
    {
        return $this->entities->findBy(Webhook::class, [], ['id' => 'DESC']);
    }

    public function getWebhook(int $id): ?Webhook
    {
        $webhook = $this->entities->find(Webhook::class, $id);
        return $webhook instanceof Webhook ? $webhook : null;
    }
}
