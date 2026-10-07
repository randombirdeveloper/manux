<?php

declare(strict_types=1);

namespace App\Application\Admin\Webhooks;

use App\Domain\Entities\Webhook;
use App\Modules\Operations\Domain\Repository\WebhookRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use App\Webhooks\WebhookDispatcher;

final class WebhookCommandService
{
    public function __construct(
        private readonly WebhookRepositoryInterface $webhooks,
        private readonly WebhookDispatcher $dispatcher,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function createWebhook(
        string $name,
        string $targetUrl,
        string $secret,
        array $events,
        bool $isActive
    ): Webhook {
        $webhook = new Webhook();
        $webhook->target_url = $targetUrl;
        $webhook->secret = $secret;
        $webhook->event = implode(',', $events);
        $webhook->setStatus($isActive ? \App\Domain\Enums\WebhookStatus::ACTIVE : \App\Domain\Enums\WebhookStatus::INACTIVE);

        $this->transactional(function () use ($webhook) {
            $this->webhooks->save($webhook);
        });

        return $webhook;
    }

    public function updateWebhook(int $id, array $data): ?Webhook
    {
        return $this->transactional(function () use ($id, $data): ?Webhook {
            $webhook = $this->webhooks->find($id);
            if (!$webhook instanceof Webhook) {
                return null;
            }

            if (!empty($data['target_url'])) {
                $webhook->target_url = (string)$data['target_url'];
            }
            if (isset($data['secret'])) {
                $webhook->secret = (string)$data['secret'];
            }
            if (isset($data['events'])) {
                $webhook->event = is_array($data['events']) ? implode(',', $data['events']) : (string)$data['events'];
            }
            if (isset($data['event'])) {
                $webhook->event = (string)$data['event'];
            }
            if (array_key_exists('status', $data)) {
                $webhook->setStatus((string)$data['status']);
            } elseif (array_key_exists('is_active', $data)) {
                $webhook->setStatus(!empty($data['is_active']) ? \App\Domain\Enums\WebhookStatus::ACTIVE : \App\Domain\Enums\WebhookStatus::INACTIVE);
            }

            $this->webhooks->save($webhook);
            return $webhook;
        });
    }

    public function deleteWebhook(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $webhook = $this->webhooks->find($id);
            if (!$webhook instanceof Webhook) {
                return false;
            }

            $this->webhooks->delete($webhook);
            return true;
        });
    }

    public function dispatchTest(int $id): bool
    {
        $webhook = $this->webhooks->find($id);
        if (!$webhook instanceof Webhook) {
            return false;
        }

        return $this->dispatcher->dispatch($webhook->target_url, [
            'event' => 'test.ping',
            'timestamp' => time(),
            'webhook_id' => $webhook->id,
        ], $webhook->secret);
    }

    public function bulkAction(string $action, array $ids): int
    {
        return $this->transactional(function () use ($action, $ids): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $webhook = $this->webhooks->find((int)$rawId);
                if (!$webhook instanceof Webhook) {
                    continue;
                }

                if ($action === 'activate') {
                    $webhook->setStatus(\App\Domain\Enums\WebhookStatus::ACTIVE);
                    $this->webhooks->save($webhook);
                    $count++;
                } elseif ($action === 'deactivate') {
                    $webhook->setStatus(\App\Domain\Enums\WebhookStatus::INACTIVE);
                    $this->webhooks->save($webhook);
                    $count++;
                } elseif ($action === 'trash' || $action === 'delete') {
                    $this->webhooks->delete($webhook);
                    $count++;
                }
            }
            return $count;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }

        return $callback();
    }
}
