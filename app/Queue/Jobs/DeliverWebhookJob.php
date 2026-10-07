<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Webhooks\WebhookDispatcher;

class DeliverWebhookJob extends Job
{
    public int $maxTries = 5;
    public int $backoffSeconds = 1;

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
            $this->backoffSeconds = (int)pow(5, max(0, $this->attempts - 1));
        }
    }
}
