<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;
use App\Database\TableGateway;
use App\I18n\Translator;

final class MigrateToV2Command implements CommandInterface
{
    private Connection $connection;
    private Translator $translator;
    private TableGateway $gateway;

    public function __construct(Connection $connection, Translator $translator, ?TableGateway $gateway = null)
    {
        $this->connection = $connection;
        $this->translator = $translator;
        $this->gateway = $gateway ?? new TableGateway($connection);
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
        $disabledList = [];
        if ($this->gateway->hasTable('settings')) {
            $row = $this->gateway->query('settings')
                ->select('value')
                ->where('key', 'disabled_plugins')
                ->first();

            if ($row && !empty($row['value'])) {
                $decoded = json_decode((string)$row['value'], true);
                if (is_array($decoded)) {
                    $disabledList = array_map('strval', $decoded);
                }
            }
        }

        if (!$this->gateway->hasTable('extension_state') && !$isDryRun) {
            $schema = new Schema($this->connection->getPdo());
            $schema->create('extension_state', function (Blueprint $table): void {
                $table->string('extension_id', 191)->primary();
                $table->boolean('is_active')->default(true);
                $table->integer('revision')->default(1);
                $table->string('installed_at', 191);
                $table->string('updated_at', 191);
            });
        }

        $count = count($disabledList);
        if (!$isDryRun && $count > 0 && $this->gateway->hasTable('extension_state')) {
            $now = gmdate('Y-m-d H:i:s');
            foreach ($disabledList as $id) {
                $this->gateway->query('extension_state')->upsert([
                    'extension_id' => $id,
                    'is_active' => 0,
                    'revision' => 1,
                    'installed_at' => $now,
                    'updated_at' => $now,
                ], ['extension_id'], ['is_active', 'updated_at']);
            }
        }

        return $count;
    }

    private function migratePageBuilderLayouts(bool $isDryRun): int
    {
        if (!$this->gateway->hasTable('page_layouts')) {
            return 0;
        }

        $rows = $this->gateway->query('page_layouts')->select('id', 'layout_data')->get();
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
                    $this->gateway->query('page_layouts')
                        ->where('id', $row['id'])
                        ->update(['layout_data' => json_encode($converted, JSON_UNESCAPED_UNICODE)]);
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
        if (!$this->gateway->hasTable('settings')) {
            return;
        }

        $row = $this->gateway->query('settings')
            ->select('value')
            ->where('key', 'active_theme')
            ->first();

        if ($row && !empty($row['value'])) {
            $theme = (string)$row['value'];
            $themeDir = \App\Core\Path::themes($theme);
            if (!is_dir($themeDir) && !$isDryRun) {
                $this->gateway->query('settings')
                    ->where('key', 'active_theme')
                    ->update(['value' => 'default']);
            }
        }
    }
}
