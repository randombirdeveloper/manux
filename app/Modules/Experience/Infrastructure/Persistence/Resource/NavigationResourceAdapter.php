<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence\Resource;

use App\Database\MemoryPdo;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Resource\ResourceAdapterInterface;
use App\View\Theme\HeaderConfig;
use PDO;

class NavigationResourceAdapter implements ResourceAdapterInterface
{
    private PDO|MemoryPdo|null $pdo;

    public function __construct(PDO|MemoryPdo|null $pdo = null)
    {
        $this->pdo = $pdo;
    }

    public function getResourceType(): string
    {
        return 'navigation';
    }

    public function getRequiredPermission(): string
    {
        return 'theme.customize';
    }

    public function read(string $tenantId, string $theme): array
    {
        $pdo = $this->getPdo();
        $stmt = $pdo->prepare('SELECT key_name, value_text FROM theme_customizations WHERE theme_name = ? AND tenant_id = ? AND scope = ?');
        $stmt->execute([$theme, $tenantId, 'navigation']);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $header = null;
        if (array_key_exists('header_menu', $rows)) {
            $decoded = json_decode((string)$rows['header_menu'], true);
            if (is_array($decoded)) {
                $header = $decoded;
            }
        }
        if ($header === null) {
            $header = HeaderConfig::getInstance()->getDefaults()['primary_nav'] ?? [];
            foreach ($header as $idx => &$item) {
                $item['id'] = $item['id'] ?? ('nav_h_' . ($idx + 1));
                $item['order'] = $item['order'] ?? ($idx + 1);
                $item['is_active'] = $item['is_active'] ?? true;
                $item['open_in_new_tab'] = $item['open_in_new_tab'] ?? false;
            }
            unset($item);
        }

        $sidebar = null;
        if (array_key_exists('sidebar_menu', $rows)) {
            $decoded = json_decode((string)$rows['sidebar_menu'], true);
            if (is_array($decoded)) {
                $sidebar = $decoded;
            }
        }
        if ($sidebar === null) {
            $sidebar = [
                ['id' => 'nav_s_1', 'route' => 'forum.index', 'label_key' => 'theme.sidebar_nav.home', 'icon' => 'fa-house', 'order' => 1, 'is_active' => true, 'open_in_new_tab' => false],
                ['id' => 'nav_s_2', 'route' => 'categories.index', 'label_key' => 'theme.sidebar_nav.all_categories', 'icon' => 'fa-folder-tree', 'order' => 2, 'is_active' => true, 'open_in_new_tab' => false],
                ['id' => 'nav_s_3', 'route' => 'threads.index', 'label_key' => 'theme.sidebar_nav.recent', 'icon' => 'fa-clock', 'order' => 3, 'is_active' => true, 'open_in_new_tab' => false],
            ];
        }

        return [
            'header' => $header,
            'sidebar' => $sidebar,
        ];
    }

    public function validate(array $mutations, string $tenantId, string $theme): array
    {
        $errors = [];

        foreach (['header', 'sidebar'] as $scope) {
            if (!array_key_exists($scope, $mutations)) {
                continue;
            }
            if (!is_array($mutations[$scope])) {
                $errors[] = "Navigation {$scope} must be an array.";
                continue;
            }

            foreach ($mutations[$scope] as $idx => $item) {
                if (!is_array($item)) {
                    $errors[] = "Navigation item at index {$idx} in {$scope} must be an object.";
                    continue;
                }
                $hasRoute = !empty($item['route']);
                $hasUrl = !empty($item['url']);
                if (!$hasRoute && !$hasUrl) {
                    $errors[] = "Navigation item at index {$idx} in {$scope} must have either route or url.";
                }
                $hasLabel = !empty($item['label']) || !empty($item['label_key']);
                if (!$hasLabel) {
                    $errors[] = "Navigation item at index {$idx} in {$scope} must have a label or label_key.";
                }
            }
        }

        return $errors;
    }

    public function apply(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $mutations): array
    {
        $errors = $this->validate($mutations, $tenantId, $theme);
        if (!empty($errors)) {
            throw new ValidationException(['navigation' => $errors]);
        }

        $before = $this->readWithPdo($pdo, $tenantId, $theme);
        $now = date('Y-m-d H:i:s');

        if (array_key_exists('header', $mutations)) {
            $this->saveMenuData($pdo, $theme, $tenantId, 'header_menu', $mutations['header'], $now);
        }

        if (array_key_exists('sidebar', $mutations)) {
            $this->saveMenuData($pdo, $theme, $tenantId, 'sidebar_menu', $mutations['sidebar'], $now);
        }

        HeaderConfig::reset();

        return [
            'before' => $before,
            'after' => $this->readWithPdo($pdo, $tenantId, $theme),
        ];
    }

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshotBefore): void
    {
        $now = date('Y-m-d H:i:s');
        if (array_key_exists('header', $snapshotBefore)) {
            $this->saveMenuData($pdo, $theme, $tenantId, 'header_menu', $snapshotBefore['header'], $now);
        }
        if (array_key_exists('sidebar', $snapshotBefore)) {
            $this->saveMenuData($pdo, $theme, $tenantId, 'sidebar_menu', $snapshotBefore['sidebar'], $now);
        }
        HeaderConfig::reset();
    }

    private function saveMenuData(PDO|MemoryPdo $pdo, string $theme, string $tenantId, string $keyName, array $data, string $now): void
    {
        $json = json_encode(array_values($data), JSON_UNESCAPED_UNICODE);
        $chk = $pdo->prepare('SELECT id FROM theme_customizations WHERE theme_name = ? AND section = ? AND key_name = ? AND tenant_id = ? LIMIT 1');
        $chk->execute([$theme, 'navigation', $keyName, $tenantId]);
        $existingId = $chk->fetchColumn();

        if ($existingId !== false) {
            $upd = $pdo->prepare('UPDATE theme_customizations SET value_text = ?, scope = ?, updated_at = ? WHERE id = ?');
            $upd->execute([$json, 'navigation', $now, (int)$existingId]);
        } else {
            $ins = $pdo->prepare('INSERT INTO theme_customizations (theme_name, section, key_name, value_text, tenant_id, scope, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([$theme, 'navigation', $keyName, $json, $tenantId, 'navigation', $now, $now]);
        }
    }

    private function readWithPdo(PDO|MemoryPdo $pdo, string $tenantId, string $theme): array
    {
        $stmt = $pdo->prepare('SELECT key_name, value_text FROM theme_customizations WHERE theme_name = ? AND tenant_id = ? AND scope = ?');
        $stmt->execute([$theme, $tenantId, 'navigation']);
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];

        $header = array_key_exists('header_menu', $rows) ? (json_decode((string)$rows['header_menu'], true) ?: []) : [];
        $sidebar = array_key_exists('sidebar_menu', $rows) ? (json_decode((string)$rows['sidebar_menu'], true) ?: []) : [];

        return [
            'header' => $header,
            'sidebar' => $sidebar,
        ];
    }

    private function getPdo(): PDO|MemoryPdo
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        if (function_exists('app') && app()->has(\App\Database\Connection::class)) {
            return app(\App\Database\Connection::class)->getPdo();
        }
        return \App\Database\Connection::getSharedInstance()?->getPdo() ?? (new \App\Database\Connection())->getPdo();
    }
}
