<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Exceptions\AppException;
use App\Queue\Job;
use App\Webhooks\WebhookDispatcher;

class DispatchWebhookJob extends Job
{
    public int $maxTries = 3;

    public function __construct(
        public string $targetUrl,
        public array $eventData,
        public string $secret
    ) {
    }

    public function handle(): void
    {
        $dispatcher = new WebhookDispatcher();
        $success = $dispatcher->dispatch($this->targetUrl, $this->eventData, $this->secret);

        if (!$success) {
            throw new AppException(__('errors.webhook_delivery_failed'));
        }
    }
}
