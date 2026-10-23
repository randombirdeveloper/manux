<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationMyBb\Adapter;

use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;
use Manux\Extension\MigrationMyBb\Reader\MyBbStreamReader;
use Manux\Extension\MigrationMyBb\Rules\MyBbPluginRuleCatalog;

final class MyBbSourceAdapter implements MigrationSourceAdapterInterface
{
    private const STANDARD_TABLES = [
        'adminlog', 'adminoptions', 'adminviews', 'announcements', 'attachments',
        'attachtypes', 'awaitingactivation', 'badwords', 'banfilters', 'banned',
        'calendar', 'calendarevents', 'captcha', 'datacache', 'delayedprune',
        'events', 'favorites', 'forums', 'forumsubscriptions', 'groupleaders',
        'helpdocs', 'helpsections', 'icons', 'joinrequests', 'mailerrors',
        'maillog', 'mailqueue', 'massemails', 'moderatorlog', 'moderators',
        'modtools', 'mycode', 'polls', 'pollvotes', 'posts', 'privatemessages',
        'profilefields', 'promotions', 'questions', 'reportedcontent', 'reputation',
        'searchlog', 'sessions', 'settinggroups', 'settings', 'smilies',
        'spiders', 'stats', 'tasks', 'tasklog', 'templates', 'templategroups',
        'templatesets', 'threadprefixes', 'threadratings', 'threads', 'threadsubscriptions',
        'threadviews', 'upgrade_data', 'userfields', 'usergroups', 'users',
        'usertitles', 'warninglevels', 'warningtypes', 'warnings'
    ];

    public function getPlatformId(): string
    {
        return 'mybb';
    }

    public function getDisplayName(): string
    {
        return 'MyBB 1.8';
    }

    public function getSupportedVersions(): array
    {
        return ['1.8', '1.8.*'];
    }

    public function detectSchema(SourceConnectionInterface $source): SchemaDetectionResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);
        $essential = ['users', 'forums', 'threads', 'posts'];
        $found = [];
        $missing = [];

        foreach ($essential as $t) {
            $candidate = $prefix . $t;
            if (in_array($candidate, $allTables, true) || in_array($t, $allTables, true)) {
                $found[] = $candidate;
            } else {
                $missing[] = $t;
            }
        }

        $isValid = count($missing) === 0;
        $version = '1.8.x';
        $settingsTable = in_array($prefix . 'settings', $allTables, true) ? $prefix . 'settings' : (in_array('settings', $allTables, true) ? 'settings' : null);

        if ($settingsTable !== null) {
            try {
                $rows = $source->query("SELECT `value` FROM `{$settingsTable}` WHERE `name` = 'versioncode' LIMIT 1");
                if (!empty($rows[0]['value'])) {
                    $version = '1.8.' . $rows[0]['value'];
                }
            } catch (\Throwable) {
                $version = '1.8.x';
            }
        }

        return new SchemaDetectionResult(
            valid: $isValid,
            platform: $this->getPlatformId(),
            detectedVersion: $version,
            tablePrefix: $prefix,
            charset: 'utf8mb4',
            tablesFound: $found,
            missingTables: $missing,
            errorMessage: $isValid ? null : 'Essential MyBB tables missing: ' . implode(', ', $missing)
        );
    }

    public function analyzeInventory(SourceConnectionInterface $source): InventoryAnalysisResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);

        $counts = [
            'users' => $this->countSafe($source, $prefix . 'users', 'users'),
            'forums' => $this->countSafe($source, $prefix . 'forums', 'forums'),
            'threads' => $this->countSafe($source, $prefix . 'threads', 'threads'),
            'posts' => $this->countSafe($source, $prefix . 'posts', 'posts'),
            'direct_messages' => $this->countSafe($source, $prefix . 'privatemessages', 'privatemessages'),
            'attachments' => $this->countSafe($source, $prefix . 'attachments', 'attachments'),
            'polls' => $this->countSafe($source, $prefix . 'polls', 'polls'),
            'reactions' => $this->countSafe($source, $prefix . 'reputation', 'reputation'),
            'subscriptions' => $this->countSafe($source, $prefix . 'threadsubscriptions', 'threadsubscriptions'),
            'moderation' => $this->countSafe($source, $prefix . 'banned', 'banned'),
        ];

        $unknownTables = [];
        $ruleCatalog = $this->getRuleCatalog();
        $pluginsFound = [];

        foreach ($allTables as $tableName) {
            $unprefixed = $prefix !== '' && str_starts_with($tableName, $prefix)
                ? substr($tableName, strlen($prefix))
                : $tableName;

            if (!in_array($unprefixed, self::STANDARD_TABLES, true)) {
                $unknownTables[] = $tableName;
                foreach ($ruleCatalog->getAllRules() as $rule) {
                    foreach ($rule['signature_tables'] as $sigTable) {
                        if ($sigTable === $unprefixed || $sigTable === $tableName) {
                            $pluginsFound[$rule['plugin_id']] = [
                                'plugin_id' => $rule['plugin_id'],
                                'matched_feature' => $rule['target_feature'],
                                'confidence' => $rule['confidence_score'],
                                'table' => $tableName,
                            ];
                        }
                    }
                }
            }
        }

        $estimatedDiskBytes = $counts['attachments'] * 512000;

        return new InventoryAnalysisResult(
            counts: $counts,
            pluginsFound: array_values($pluginsFound),
            unknownTables: $unknownTables,
            estimatedDiskBytes: $estimatedDiskBytes,
            storagePaths: ['uploads', 'images/avatars'],
            customFields: []
        );
    }

    public function getRuleCatalog(): PluginRuleCatalog
    {
        return MyBbPluginRuleCatalog::create();
    }

    public function getSupportedEntities(): array
    {
        return [
            'users',
            'forums',
            'threads',
            'posts',
            'direct_messages',
            'attachments',
            'polls',
            'reactions',
            'subscriptions',
            'moderation',
            'branding',
        ];
    }

    public function createStreamReader(string $entityType, SourceConnectionInterface $source, array $options = []): StreamReaderInterface
    {
        $prefix = $this->detectPrefix($source->getTables());
        return new MyBbStreamReader($entityType, $source, $prefix, $options);
    }

    private function detectPrefix(array $tables): string
    {
        foreach ($tables as $table) {
            if (str_ends_with($table, 'users')) {
                return substr($table, 0, -5);
            }
            if (str_ends_with($table, 'threads')) {
                return substr($table, 0, -7);
            }
        }
        return 'mybb_';
    }

    private function countSafe(SourceConnectionInterface $source, string ...$candidates): int
    {
        $all = $source->getTables();
        foreach ($candidates as $cand) {
            if (in_array($cand, $all, true)) {
                try {
                    return $source->getRowCount($cand);
                } catch (\Throwable) {
                    return 0;
                }
            }
        }
        return 0;
    }
}
