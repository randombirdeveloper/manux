<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Webhooks\WebhookDispatcher;

class DeliverWebhookJob extends Job
{
    public function __construct(
        public string $targetUrl,
        public array $eventData,
        public string $secret
    ) {}

    public function handle(): void
    {
        $dispatcher = new WebhookDispatcher();
        $dispatcher->dispatch($this->targetUrl, $this->eventData, $this->secret);
    }
}

