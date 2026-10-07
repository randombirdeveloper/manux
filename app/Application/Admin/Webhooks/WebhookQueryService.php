<?php

declare(strict_types=1);

namespace App\Application\Admin\Webhooks;

use App\Domain\Entities\Webhook;
use App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface;

final class WebhookQueryService
{
    public function __construct(
        private readonly WebhookRepositoryInterface $webhooks
    ) {
    }

    public function getAllWebhooks(): array
    {
        return $this->webhooks->findAll();
    }

    public function getWebhook(int $id): ?Webhook
    {
        $webhook = $this->webhooks->find($id);
        return $webhook instanceof Webhook ? $webhook : null;
    }
}
