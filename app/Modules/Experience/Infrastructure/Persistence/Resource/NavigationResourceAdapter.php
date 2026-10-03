<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence\Resource;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Resource\ResourceAdapterInterface;
use App\View\Theme\HeaderConfig;
use PDO;

class NavigationResourceAdapter implements ResourceAdapterInterface
{
    private ?Connection $connection;

    public function __construct(Connection|PDO|MemoryPdo|null $connectionOrPdo = null)
    {
        if ($connectionOrPdo instanceof Connection) {
            $this->connection = $connectionOrPdo;
        } elseif ($connectionOrPdo instanceof PDO || $connectionOrPdo instanceof MemoryPdo) {
            $this->connection = new Connection($connectionOrPdo);
        } else {
            $this->connection = null;
        }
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
        $conn = $this->resolveConnection();
        return $this->readWithConnection($conn, $tenantId, $theme);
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

        $conn = new Connection($pdo);
        $before = $this->readWithConnection($conn, $tenantId, $theme);
        $now = date('Y-m-d H:i:s');

        if (array_key_exists('header', $mutations)) {
            $this->saveMenuData($conn, $theme, $tenantId, 'header_menu', $mutations['header'], $now);
        }

        if (array_key_exists('sidebar', $mutations)) {
            $this->saveMenuData($conn, $theme, $tenantId, 'sidebar_menu', $mutations['sidebar'], $now);
        }

        HeaderConfig::reset();

        return [
            'before' => $before,
            'after' => $this->readWithConnection($conn, $tenantId, $theme),
        ];
    }

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshotBefore): void
    {
        $conn = new Connection($pdo);
        $now = date('Y-m-d H:i:s');
        if (array_key_exists('header', $snapshotBefore)) {
            $this->saveMenuData($conn, $theme, $tenantId, 'header_menu', $snapshotBefore['header'], $now);
        }
        if (array_key_exists('sidebar', $snapshotBefore)) {
            $this->saveMenuData($conn, $theme, $tenantId, 'sidebar_menu', $snapshotBefore['sidebar'], $now);
        }
        HeaderConfig::reset();
    }

    private function saveMenuData(Connection $conn, string $theme, string $tenantId, string $keyName, array $data, string $now): void
    {
        $json = json_encode(array_values($data), JSON_UNESCAPED_UNICODE);
        $existing = (new QueryBuilder($conn))
            ->table('theme_customizations')
            ->select('id')
            ->where('theme_name', '=', $theme)
            ->where('section', '=', 'navigation')
            ->where('key_name', '=', $keyName)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        if (is_array($existing) && isset($existing['id'])) {
            (new QueryBuilder($conn))
                ->table('theme_customizations')
                ->where('id', '=', (int)$existing['id'])
                ->update([
                    'value_text' => $json,
                    'scope' => 'navigation',
                    'updated_at' => $now,
                ]);
        } else {
            (new QueryBuilder($conn))
                ->table('theme_customizations')
                ->insert([
                    'theme_name' => $theme,
                    'section' => 'navigation',
                    'key_name' => $keyName,
                    'value_text' => $json,
                    'tenant_id' => $tenantId,
                    'scope' => 'navigation',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        }
    }

    private function readWithConnection(Connection $conn, string $tenantId, string $theme): array
    {
        $rows = (new QueryBuilder($conn))
            ->table('theme_customizations')
            ->select('key_name', 'value_text')
            ->where('theme_name', '=', $theme)
            ->where('tenant_id', '=', $tenantId)
            ->where('scope', '=', 'navigation')
            ->get();

        $pair = [];
        foreach ($rows as $r) {
            if (is_array($r) && isset($r['key_name'])) {
                $pair[(string)$r['key_name']] = $r['value_text'] ?? '';
            }
        }

        $header = null;
        if (array_key_exists('header_menu', $pair)) {
            $decoded = json_decode((string)$pair['header_menu'], true);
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
        if (array_key_exists('sidebar_menu', $pair)) {
            $decoded = json_decode((string)$pair['sidebar_menu'], true);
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

    private function resolveConnection(): Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }
        if (function_exists('app') && app()->has(Connection::class)) {
            return app(Connection::class);
        }
        return Connection::getSharedInstance() ?? new Connection();
    }
}
