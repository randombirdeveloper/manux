<?php

declare(strict_types=1);

namespace App\Modules\Operations\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;
use App\Domain\Repositories\WebhookDeliveryRepositoryInterface as LegacyWebhookDeliveryRepositoryInterface;
use App\Modules\Operations\Domain\Repository\WebhookDeliveryRepositoryInterface;

class DatabaseWebhookDeliveryRepository implements WebhookDeliveryRepositoryInterface, LegacyWebhookDeliveryRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findByWebhook(int $webhookId, int $limit = 50): array
    {
        $settings = $this->entityStore->findBy(
            SystemSetting::class,
            ['key_name' => ['LIKE', 'wh_deliv_' . $webhookId . '_%']],
            ['updated_at' => 'DESC'],
            $limit
        );

        $deliveries = [];
        foreach ($settings as $setting) {
            $decoded = json_decode($setting->value_text, true);
            if (is_array($decoded)) {
                $deliveries[] = (object)array_merge(['id' => $setting->key_name], $decoded);
            }
        }

        return $deliveries;
    }

    public function save(object $delivery): void
    {
        $data = (array)$delivery;
        $webhookId = $data['webhook_id'] ?? 0;
        $deliveryId = $data['id'] ?? uniqid();
        $key = 'wh_deliv_' . $webhookId . '_' . $deliveryId;
        $value = json_encode($data);

        $setting = $this->entityStore->find(SystemSetting::class, $key);
        if (!$setting instanceof SystemSetting) {
            $setting = new SystemSetting();
            $setting->key_name = $key;
        }
        $setting->value_text = (string)$value;
        $setting->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($setting);
    }
}
