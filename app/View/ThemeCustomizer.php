<?php

declare(strict_types=1);

namespace App\View;

use App\Application\Contracts\ThemeCustomizationRepositoryInterface;
use App\Database\Connection;
use PDO;

class ThemeCustomizer implements ThemeCustomizationRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getCustomizations(string $themeName, string $tenantId = 'default'): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT section, key_name, value_text FROM theme_customizations WHERE theme_name = :theme AND tenant_id = :tenant");
        if ($stmt !== false) {
            $stmt->execute(['theme' => $themeName, 'tenant' => $tenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = [];
        }

        $customizations = [];
        foreach ($rows as $row) {
            $customizations[$row['section']][$row['key_name']] = $row['value_text'];
        }

        return $customizations;
    }

    public function saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default'): bool
    {
        $pdo = $this->connection->getPdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $upsert = $driver === 'sqlite'
            ? 'ON CONFLICT(theme_name, section, key_name, tenant_id) DO UPDATE SET value_text = excluded.value_text, updated_at = CURRENT_TIMESTAMP'
            : 'ON DUPLICATE KEY UPDATE value_text = VALUES(value_text), updated_at = CURRENT_TIMESTAMP';
        $stmt = $pdo->prepare("INSERT INTO theme_customizations (theme_name, section, key_name, value_text, tenant_id)
            VALUES (:theme, :section, :key, :val, :tenant) {$upsert}");
        if ($stmt !== false) {
            return (bool)$stmt->execute([
                'theme' => $themeName,
                'section' => $section,
                'key' => $key,
                'val' => $value,
                'tenant' => $tenantId,
            ]);
        }
        return false;
    }

    public function saveBatch(string $themeName, array $customizations, string $tenantId = 'default'): void
    {
        foreach ($customizations as $section => $fields) {
            if (is_array($fields)) {
                foreach ($fields as $key => $val) {
                    $this->saveCustomization($themeName, $section, $key, (string)$val, $tenantId);
                }
            }
        }
    }

    public function generateCustomCss(string $themeName, string $tenantId = 'default'): string
    {
        $custom = $this->getCustomizations($themeName, $tenantId);
        if (empty($custom)) {
            return '';
        }

        $css = ":root {\n";
        if (isset($custom['colors'])) {
            foreach ($custom['colors'] as $key => $val) {
                $css .= "  --color-{$key}: {$val};\n";
            }
        }
        if (isset($custom['typography'])) {
            foreach ($custom['typography'] as $key => $val) {
                $css .= "  --font-{$key}: {$val};\n";
            }
        }
        $css .= "}\n";

        if (!empty($custom['custom_css']['code'])) {
            $css .= "\n" . $custom['custom_css']['code'] . "\n";
        }

        return $css;
    }

    public function resetCustomizations(string $themeName, string $tenantId = 'default'): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM theme_customizations WHERE theme_name = :theme AND tenant_id = :tenant");
        if ($stmt !== false) {
            return (bool)$stmt->execute(['theme' => $themeName, 'tenant' => $tenantId]);
        }
        return false;
    }
}
