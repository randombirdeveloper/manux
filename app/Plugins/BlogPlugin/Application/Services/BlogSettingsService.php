<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Repositories\BlogSettingsRepositoryInterface;

class BlogSettingsService
{
    private array $defaults = [
        'slider_enabled' => true,
        'slider_period' => '30d',
        'slider_limit' => 5,
        'slider_autoplay' => false,
        'posts_per_page' => 10,
        'comments_enabled' => true,
        'guest_comments' => true,
        'auto_approve_comments' => false,
        'require_review' => true,
    ];

    public function __construct(
        private readonly BlogSettingsRepositoryInterface $settingsRepo
    ) {
    }

    public function get(string $key, mixed $default = null, string $tenantId = 'default'): mixed
    {
        $val = $this->settingsRepo->get($tenantId, $key);
        if ($val !== null) {
            return $val;
        }

        return $default ?? ($this->defaults[$key] ?? null);
    }

    public function all(string $tenantId = 'default'): array
    {
        $saved = $this->settingsRepo->all($tenantId);
        return array_merge($this->defaults, $saved);
    }

    public function set(string $key, mixed $value, string $tenantId = 'default'): void
    {
        $this->settingsRepo->set($tenantId, $key, $value);
    }

    public function save(array $settings, string $tenantId = 'default'): void
    {
        $this->settingsRepo->setMultiple($tenantId, $settings);
    }
}
