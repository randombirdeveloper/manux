<?php

declare(strict_types=1);

namespace App\Application\Admin\Webhooks;

use App\Domain\Entities\SystemSetting;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;

final class WebhookDeliveryQueryService
{
    public function __construct(
        private readonly SettingsRepositoryInterface $settings
    ) {
    }

    public function getDeliveries(): array
    {
        $settings = $this->settings->findAll();

        $deliveries = [];
        foreach ($settings as $s) {
            if ($s instanceof SystemSetting && str_starts_with((string)$s->key_name, 'wh_deliv_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $deliveries[] = array_merge(['id' => $s->key_name], $decoded);
                }
            }
        }

        return $deliveries;
    }
}
