<?php

declare(strict_types=1);

namespace App\Application\Admin\Webhooks;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Webhook;
use App\Webhooks\WebhookDispatcher;

final class WebhookCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly WebhookDispatcher $dispatcher
    ) {}

    public function createWebhook(
        string $name,
        string $targetUrl,
        string $secret,
        array $events,
        bool $isActive
    ): Webhook {
        return $this->entities->transactional(function () use ($targetUrl, $secret, $events, $isActive): Webhook {
            $webhook = new Webhook();
            $webhook->target_url = $targetUrl;
            $webhook->secret = $secret;
            $webhook->event = implode(',', $events);
            $webhook->status = $isActive ? 'active' : 'inactive';

            $this->entities->persist($webhook);
            $this->entities->flush();

            return $webhook;
        });
    }

    public function updateWebhook(int $id, array $data): ?Webhook
    {
        return $this->entities->transactional(function () use ($id, $data): ?Webhook {
            $webhook = $this->entities->find(Webhook::class, $id);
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
                $webhook->status = (string)$data['status'];
            } elseif (array_key_exists('is_active', $data)) {
                $webhook->status = !empty($data['is_active']) ? 'active' : 'inactive';
            }

            $this->entities->persist($webhook);
            $this->entities->flush();

            return $webhook;
        });
    }

    public function deleteWebhook(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $webhook = $this->entities->find(Webhook::class, $id);
            if (!$webhook instanceof Webhook) {
                return false;
            }

            $this->entities->remove($webhook);
            $this->entities->flush();

            return true;
        });
    }

    public function dispatchTest(int $id): bool
    {
        $webhook = $this->entities->find(Webhook::class, $id);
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
        return $this->entities->transactional(function () use ($action, $ids): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $webhook = $this->entities->find(Webhook::class, (int)$rawId);
                if (!$webhook instanceof Webhook) {
                    continue;
                }

                if ($action === 'activate') {
                    $webhook->status = 'active';
                    $this->entities->persist($webhook);
                    $count++;
                } elseif ($action === 'deactivate') {
                    $webhook->status = 'inactive';
                    $this->entities->persist($webhook);
                    $count++;
                } elseif ($action === 'trash' || $action === 'delete') {
                    $this->entities->remove($webhook);
                    $count++;
                }
            }
            $this->entities->flush();
            return $count;
        });
    }
}
