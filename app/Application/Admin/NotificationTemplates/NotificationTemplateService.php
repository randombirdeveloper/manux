<?php

declare(strict_types=1);

namespace App\Application\Admin\NotificationTemplates;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\SystemSetting;

final class NotificationTemplateService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getAllTemplates(): array
    {
        $settings = $this->entities->findBy(SystemSetting::class);
        $templates = [];
        foreach ($settings as $s) {
            if ($s instanceof SystemSetting && str_starts_with((string)$s->key_name, 'notif_tpl_')) {
                $decoded = json_decode((string)$s->value_text, true);
                if (is_array($decoded)) {
                    $keyName = str_replace('notif_tpl_', '', (string)$s->key_name);
                    $templates[] = array_merge(['id' => $s->key_name, 'key' => $keyName], $decoded);
                }
            }
        }
        return $templates;
    }

    public function getStats(array $templates): array
    {
        $total = count($templates);
        $mail = count(array_filter($templates, fn($t) => is_array($t) && ($t['channel'] ?? '') === 'mail'));
        $database = count(array_filter($templates, fn($t) => is_array($t) && ($t['channel'] ?? '') === 'database'));

        return [
            'total' => $total,
            'mail' => $mail,
            'database' => $database,
        ];
    }

    public function getTemplate(string|int $id): ?array
    {
        $settingKey = str_starts_with((string)$id, 'notif_tpl_') ? (string)$id : 'notif_tpl_' . $id;
        $setting = $this->entities->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
        if (!$setting instanceof SystemSetting) {
            return null;
        }

        $template = json_decode((string)$setting->value_text, true);
        if (!is_array($template)) {
            $template = [];
        }
        $template['id'] = $setting->key_name;
        return $template;
    }

    public function saveTemplate(string $eventKey, string $channel, string $subject, string $bodyTemplate): bool
    {
        if ($eventKey === '') {
            return false;
        }

        return $this->entities->transactional(function () use ($eventKey, $channel, $subject, $bodyTemplate): bool {
            $settingKey = 'notif_tpl_' . $eventKey;
            $setting = $this->entities->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
            if (!$setting instanceof SystemSetting) {
                $setting = new SystemSetting();
                $setting->key_name = $settingKey;
            }

            $setting->value_text = (string)json_encode([
                'event_key' => $eventKey,
                'channel' => $channel,
                'subject' => $subject,
                'body_template' => $bodyTemplate,
            ], JSON_UNESCAPED_UNICODE);
            $setting->updated_at = date('Y-m-d H:i:s');

            $this->entities->persist($setting);
            $this->entities->flush();
            return true;
        });
    }

    public function deleteTemplate(string|int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $settingKey = str_starts_with((string)$id, 'notif_tpl_') ? (string)$id : 'notif_tpl_' . $id;
            $setting = $this->entities->findOneBy(SystemSetting::class, ['key_name' => $settingKey]);
            if (!$setting instanceof SystemSetting) {
                return false;
            }

            $this->entities->remove($setting);
            $this->entities->flush();
            return true;
        });
    }
}
