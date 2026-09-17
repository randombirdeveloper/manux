<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Core\Routing\Contracts\RouteLocalizationPolicyInterface;

class LocalizationPolicy implements RouteLocalizationPolicyInterface
{
    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $revision = 1;
    public int $schema_version = 1;

    public string $url_behavior_version = 'legacy';
    public string $url_mode = 'follow_interface';
    public string $url_fixed_locale = 'en';
    public string $url_prefix_mode = 'all';
    public string $url_default_locale = 'tr';
    public string $url_catalog_revision = 'v1';

    public string $date_behavior_version = 'legacy';
    public string $date_mode = 'interface';
    public string $date_fixed_locale = 'en-GB';
    public ?string $date_locale_map = '{"tr":"tr-TR","en":"en-GB","de":"de-DE"}';
    public string $date_style = 'long';
    public string $date_numeric_pattern = 'YYYY-MM-DD';
    public string $date_hour_cycle = 'locale';
    public int $date_show_seconds = 0;
    public int $date_english_ordinal = 0;
    public string $date_timezone = 'UTC';
    public string $date_relative_window = 'off';

    public int $admin_inherit_date = 1;
    public ?string $admin_date_profile = null;

    public ?int $updated_by = null;
    public string $updated_at = '';

    public function __construct()
    {
        $this->updated_at = date('Y-m-d H:i:s');
    }

    public static function createDefault(string $tenantId = 'default'): self
    {
        $policy = new self();
        $policy->tenant_id = $tenantId;
        $policy->revision = 1;
        $policy->schema_version = 1;
        $policy->url_behavior_version = 'legacy';
        $policy->date_behavior_version = 'legacy';
        return $policy;
    }

    public static function createManagedDefault(string $tenantId = 'default', string $defaultLocale = 'tr'): self
    {
        $policy = new self();
        $policy->tenant_id = $tenantId;
        $policy->revision = 1;
        $policy->schema_version = 1;
        $policy->url_behavior_version = 'managed';
        $policy->url_mode = 'follow_interface';
        $policy->url_fixed_locale = 'en';
        $policy->url_prefix_mode = 'all';
        $policy->url_default_locale = $defaultLocale;
        $policy->url_catalog_revision = 'v1';

        $policy->date_behavior_version = 'managed';
        $policy->date_mode = 'interface';
        $policy->date_fixed_locale = 'en-GB';
        $policy->setDateLocaleMap([
            'tr' => 'tr-TR',
            'en' => 'en-GB',
            'de' => 'de-DE',
        ]);
        $policy->date_style = 'long';
        $policy->date_numeric_pattern = 'YYYY-MM-DD';
        $policy->date_hour_cycle = 'locale';
        $policy->date_show_seconds = 0;
        $policy->date_english_ordinal = 0;
        $policy->date_timezone = 'Europe/Istanbul';
        $policy->date_relative_window = 'off';
        $policy->admin_inherit_date = 1;

        return $policy;
    }

    public function isLegacyUrl(): bool
    {
        return $this->url_behavior_version === 'legacy';
    }

    public function getUrlMode(): string
    {
        return $this->url_mode;
    }

    public function getUrlFixedLocale(): string
    {
        return $this->url_fixed_locale;
    }

    public function getUrlPrefixMode(): string
    {
        return $this->url_prefix_mode;
    }

    public function getUrlDefaultLocale(): string
    {
        return $this->url_default_locale;
    }

    public function isLegacyDate(): bool
    {
        return $this->date_behavior_version === 'legacy';
    }

    public function getDateLocaleMap(): array
    {
        if ($this->date_locale_map === null || $this->date_locale_map === '') {
            return [
                'tr' => 'tr-TR',
                'en' => 'en-GB',
                'de' => 'de-DE',
            ];
        }

        $decoded = json_decode($this->date_locale_map, true);
        return is_array($decoded) ? $decoded : [
            'tr' => 'tr-TR',
            'en' => 'en-GB',
            'de' => 'de-DE',
        ];
    }

    public function setDateLocaleMap(array $map): void
    {
        $encoded = json_encode($map, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->date_locale_map = $encoded !== false ? $encoded : null;
    }

    public function getAdminDateProfile(): ?array
    {
        if ($this->admin_date_profile === null || $this->admin_date_profile === '') {
            return null;
        }

        $decoded = json_decode($this->admin_date_profile, true);
        return is_array($decoded) ? $decoded : null;
    }

    public function setAdminDateProfile(?array $profile): void
    {
        if ($profile !== null) {
            $encoded = json_encode($profile, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $this->admin_date_profile = $encoded !== false ? $encoded : null;
        } else {
            $this->admin_date_profile = null;
        }
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'revision' => $this->revision,
            'schema_version' => $this->schema_version,
            'url_behavior_version' => $this->url_behavior_version,
            'url_mode' => $this->url_mode,
            'url_fixed_locale' => $this->url_fixed_locale,
            'url_prefix_mode' => $this->url_prefix_mode,
            'url_default_locale' => $this->url_default_locale,
            'url_catalog_revision' => $this->url_catalog_revision,
            'date_behavior_version' => $this->date_behavior_version,
            'date_mode' => $this->date_mode,
            'date_fixed_locale' => $this->date_fixed_locale,
            'date_locale_map' => $this->getDateLocaleMap(),
            'date_style' => $this->date_style,
            'date_numeric_pattern' => $this->date_numeric_pattern,
            'date_hour_cycle' => $this->date_hour_cycle,
            'date_show_seconds' => (bool)$this->date_show_seconds,
            'date_english_ordinal' => (bool)$this->date_english_ordinal,
            'date_timezone' => $this->date_timezone,
            'date_relative_window' => $this->date_relative_window,
            'admin_inherit_date' => (bool)$this->admin_inherit_date,
            'admin_date_profile' => $this->getAdminDateProfile(),
            'updated_by' => $this->updated_by,
            'updated_at' => $this->updated_at,
        ];
    }

    public static function fromArray(array $data): self
    {
        $policy = new self();
        if (isset($data['id'])) {
            $policy->id = (int)$data['id'];
        }
        $policy->tenant_id = (string)($data['tenant_id'] ?? 'default');
        $policy->revision = (int)($data['revision'] ?? 1);
        $policy->schema_version = (int)($data['schema_version'] ?? 1);

        $policy->url_behavior_version = (string)($data['url_behavior_version'] ?? 'legacy');
        $policy->url_mode = (string)($data['url_mode'] ?? 'follow_interface');
        $policy->url_fixed_locale = (string)($data['url_fixed_locale'] ?? 'en');
        $policy->url_prefix_mode = (string)($data['url_prefix_mode'] ?? 'all');
        $policy->url_default_locale = (string)($data['url_default_locale'] ?? 'tr');
        $policy->url_catalog_revision = (string)($data['url_catalog_revision'] ?? 'v1');

        $policy->date_behavior_version = (string)($data['date_behavior_version'] ?? 'legacy');
        $policy->date_mode = (string)($data['date_mode'] ?? 'interface');
        $policy->date_fixed_locale = (string)($data['date_fixed_locale'] ?? 'en-GB');

        if (isset($data['date_locale_map'])) {
            if (is_array($data['date_locale_map'])) {
                $policy->setDateLocaleMap($data['date_locale_map']);
            } elseif (is_string($data['date_locale_map'])) {
                $policy->date_locale_map = $data['date_locale_map'];
            }
        }

        $policy->date_style = (string)($data['date_style'] ?? 'long');
        $policy->date_numeric_pattern = (string)($data['date_numeric_pattern'] ?? 'YYYY-MM-DD');
        $policy->date_hour_cycle = (string)($data['date_hour_cycle'] ?? 'locale');
        $policy->date_show_seconds = !empty($data['date_show_seconds']) ? 1 : 0;
        $policy->date_english_ordinal = !empty($data['date_english_ordinal']) ? 1 : 0;
        $policy->date_timezone = (string)($data['date_timezone'] ?? 'UTC');
        $policy->date_relative_window = (string)($data['date_relative_window'] ?? 'off');

        $policy->admin_inherit_date = !isset($data['admin_inherit_date']) || !empty($data['admin_inherit_date']) ? 1 : 0;
        if (isset($data['admin_date_profile'])) {
            if (is_array($data['admin_date_profile'])) {
                $policy->setAdminDateProfile($data['admin_date_profile']);
            } elseif (is_string($data['admin_date_profile'])) {
                $policy->admin_date_profile = $data['admin_date_profile'];
            }
        }

        $policy->updated_by = isset($data['updated_by']) ? (int)$data['updated_by'] : null;
        $policy->updated_at = (string)($data['updated_at'] ?? date('Y-m-d H:i:s'));

        return $policy;
    }
}
