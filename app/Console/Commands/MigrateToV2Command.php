<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\I18n\Translator;
use App\View\ThemeManager;
use PDO;

final class MigrateToV2Command implements CommandInterface
{
    private Connection $connection;
    private Translator $translator;

    public function __construct(Connection $connection, Translator $translator)
    {
        $this->connection = $connection;
        $this->translator = $translator;
    }

    public function getName(): string
    {
        return 'migrate:v2';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.migrate_v2_desc');
    }

    public function execute(array $args): int
    {
        $isDryRun = in_array('--dry-run', $args, true);
        if ($isDryRun) {
            echo $this->translator->trans('cli.migrate_v2_dry_run_notice') . PHP_EOL;
        }

        $migratedPluginsCount = $this->migrateExtensionState($isDryRun);
        echo $this->translator->trans('cli.migrate_v2_migrated_plugins', ['count' => $migratedPluginsCount]) . PHP_EOL;

        $migratedLayoutsCount = $this->migratePageBuilderLayouts($isDryRun);
        echo $this->translator->trans('cli.migrate_v2_migrated_layouts', ['count' => $migratedLayoutsCount]) . PHP_EOL;

        $this->validateThemePreferences($isDryRun);
        echo $this->translator->trans('cli.migrate_v2_validated_themes') . PHP_EOL;

        echo $this->translator->trans('cli.migrate_v2_success') . PHP_EOL;
        return 0;
    }

    private function migrateExtensionState(bool $isDryRun): int
    {
        $pdo = $this->connection->getPdo();
        $disabledList = [];
        if ($this->hasTable($pdo, 'settings')) {
            $stmt = $pdo->prepare("SELECT value FROM settings WHERE key = :key LIMIT 1");
            $stmt->execute([':key' => 'disabled_plugins']);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($row && !empty($row['value'])) {
                $decoded = json_decode((string)$row['value'], true);
                if (is_array($decoded)) {
                    $disabledList = array_map('strval', $decoded);
                }
            }
        }

        if (!$this->hasTable($pdo, 'extension_state') && !$isDryRun) {
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $pdo->exec("CREATE TABLE IF NOT EXISTS extension_state (
                    extension_id VARCHAR(191) PRIMARY KEY,
                    is_active INTEGER NOT NULL DEFAULT 1,
                    revision INTEGER NOT NULL DEFAULT 1,
                    installed_at VARCHAR(191) NOT NULL,
                    updated_at VARCHAR(191) NOT NULL
                )");
            } else {
                $pdo->exec("CREATE TABLE IF NOT EXISTS extension_state (
                    extension_id VARCHAR(191) PRIMARY KEY,
                    is_active TINYINT(1) NOT NULL DEFAULT 1,
                    revision INT NOT NULL DEFAULT 1,
                    installed_at DATETIME NOT NULL,
                    updated_at DATETIME NOT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            }
        }

        $count = count($disabledList);
        if (!$isDryRun && $count > 0 && $this->hasTable($pdo, 'extension_state')) {
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            $sql = ($driver === 'sqlite')
                ? "INSERT INTO extension_state (extension_id, is_active, revision, installed_at, updated_at) VALUES (:id, 0, 1, :now, :now) ON CONFLICT(extension_id) DO UPDATE SET is_active = 0, updated_at = :now"
                : "INSERT INTO extension_state (extension_id, is_active, revision, installed_at, updated_at) VALUES (:id, 0, 1, :now, :now) ON DUPLICATE KEY UPDATE is_active = 0, updated_at = :now";
            $insert = $pdo->prepare($sql);
            $now = gmdate('Y-m-d H:i:s');
            foreach ($disabledList as $id) {
                $insert->execute([':id' => $id, ':now' => $now]);
            }
        }

        return $count;
    }

    private function migratePageBuilderLayouts(bool $isDryRun): int
    {
        $pdo = $this->connection->getPdo();
        if (!$this->hasTable($pdo, 'page_layouts')) {
            return 0;
        }

        $stmt = $pdo->query("SELECT id, layout_data FROM page_layouts");
        if ($stmt === false) {
            return 0;
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $migrated = 0;

        foreach ($rows as $row) {
            $data = json_decode((string)($row['layout_data'] ?? '[]'), true);
            if (!is_array($data)) {
                continue;
            }

            $hasLegacyFormat = false;
            $converted = [];
            foreach ($data as $block) {
                if (isset($block['type']) && !isset($block['component'])) {
                    $hasLegacyFormat = true;
                    $converted[] = [
                        'component' => $this->mapLegacyBlockToComponent((string)$block['type']),
                        'props' => $block['props'] ?? $block['settings'] ?? [],
                        'children' => $block['children'] ?? [],
                    ];
                } else {
                    $converted[] = $block;
                }
            }

            if ($hasLegacyFormat) {
                $migrated++;
                if (!$isDryRun) {
                    $update = $pdo->prepare("UPDATE page_layouts SET layout_data = :data WHERE id = :id");
                    $update->execute([
                        ':data' => json_encode($converted, JSON_UNESCAPED_UNICODE),
                        ':id' => $row['id'],
                    ]);
                }
            }
        }

        return $migrated;
    }

    private function mapLegacyBlockToComponent(string $legacyType): string
    {
        return match ($legacyType) {
            'forum.topics', 'topics', 'recent_topics' => 'forum.thread_list',
            'forum.categories', 'categories' => 'forum.category_list',
            'stats', 'forum_stats' => 'forum.statistics',
            default => $legacyType,
        };
    }

    private function validateThemePreferences(bool $isDryRun): void
    {
        $pdo = $this->connection->getPdo();
        if (!$this->hasTable($pdo, 'settings')) {
            return;
        }

        $stmt = $pdo->prepare("SELECT value FROM settings WHERE key = :key LIMIT 1");
        $stmt->execute([':key' => 'active_theme']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && !empty($row['value'])) {
            $theme = (string)$row['value'];
            $themeDir = \App\Core\Path::themes($theme);
            if (!is_dir($themeDir) && !$isDryRun) {
                $update = $pdo->prepare("UPDATE settings SET value = :val WHERE key = :key");
                $update->execute([':val' => 'default', ':key' => 'active_theme']);
            }
        }
    }

    private function hasTable(PDO|\App\Database\MemoryPdo $pdo, string $tableName): bool
    {
        if ($pdo instanceof \App\Database\MemoryPdo) {
            return $pdo->hasTable($tableName);
        }
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $pdo->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name = :name");
            $stmt->execute([':name' => $tableName]);
            return $stmt->fetchColumn() !== false;
        }
        $stmt = $pdo->prepare("SHOW TABLES LIKE :name");
        $stmt->execute([':name' => $tableName]);
        return $stmt->fetchColumn() !== false;
    }
}
