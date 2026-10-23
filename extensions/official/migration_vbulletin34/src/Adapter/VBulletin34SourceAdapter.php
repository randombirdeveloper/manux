<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin34\Adapter;

use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;
use Manux\Extension\MigrationVBulletin34\Reader\VBulletin34StreamReader;
use Manux\Extension\MigrationVBulletin34\Rules\VBulletin34PluginRuleCatalog;

final class VBulletin34SourceAdapter implements MigrationSourceAdapterInterface
{
    private const STANDARD_TABLES = [
        'access', 'administrator', 'adminlog', 'adminmessage', 'adminutil',
        'announcement', 'announcementread', 'attachment', 'attachmentpermission',
        'attachmenttype', 'attachmentviews', 'avatar', 'bbcode', 'cachy',
        'calendar', 'calendarcustomfield', 'calendarmoderator', 'cpsession',
        'cron', 'cronlog', 'customavatar', 'customprofilepic', 'datastore',
        'deletionlog', 'editlog', 'event', 'eventhighlight', 'faq', 'forum',
        'forumpermission', 'forumprefixset', 'forumread', 'holiday', 'icon',
        'imagecategory', 'imagecategorypermission', 'infraction', 'infractionban',
        'infractiongroup', 'infractionlevel', 'language', 'mailqueue', 'moderator',
        'moderatorlog', 'passwordhistory', 'paymentapi', 'paymentinfo',
        'paymenttransaction', 'phrase', 'phrasetype', 'pm', 'pmreceipt',
        'pmtext', 'pod_schedule', 'podcast', 'podcastitem', 'poll', 'pollvote',
        'post', 'posthash', 'postlog', 'postparsed', 'prefix', 'prefixset',
        'profilefield', 'profilefieldcategory', 'pt_issue', 'pt_issuenote',
        'ranks', 'reminder', 'reputation', 'reputationlevel', 'rssfeed',
        'rsslog', 'searchintro', 'searchlog', 'session', 'setting',
        'settinggroup', 'sigparsed', 'sigpic', 'smilie', 'stats', 'style',
        'stylevar', 'subscribeevent', 'subscribeforum', 'subscribethread',
        'subscription', 'subscriptionlog', 'subscriptionpermission', 'tachyforumpost',
        'tachythreadpost', 'template', 'templatehistory', 'thread', 'threadrate',
        'threadread', 'threadredirect', 'threadviews', 'upgradelog', 'user',
        'useractivation', 'userban', 'usercss', 'usercsscache', 'userfield',
        'usergroup', 'usergroupleader', 'usergrouprequest', 'userlist',
        'usernote', 'userpromotion', 'userstats', 'usertextfield', 'usertitle',
        'word'
    ];

    public function getPlatformId(): string
    {
        return 'vbulletin34';
    }

    public function getDisplayName(): string
    {
        return 'vBulletin 3.x / 4.x';
    }

    public function getSupportedVersions(): array
    {
        return ['3.8', '4.0', '4.1', '4.2', '3.*', '4.*'];
    }

    public function detectSchema(SourceConnectionInterface $source): SchemaDetectionResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);
        $essential = ['user', 'forum', 'thread', 'post'];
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
        $version = '4.2.x';
        $settingTable = in_array($prefix . 'setting', $allTables, true) ? $prefix . 'setting' : (in_array('setting', $allTables, true) ? 'setting' : null);

        if ($settingTable !== null) {
            try {
                $rows = $source->query("SELECT `value` FROM `{$settingTable}` WHERE `varname` = 'templateversion' LIMIT 1");
                if (!empty($rows[0]['value'])) {
                    $version = (string)$rows[0]['value'];
                }
            } catch (\Throwable) {
                $version = '4.2.x';
            }
        }

        return new SchemaDetectionResult(
            valid: $isValid,
            platform: $this->getPlatformId(),
            detectedVersion: $version,
            tablePrefix: $prefix,
            charset: 'utf8',
            tablesFound: $found,
            missingTables: $missing,
            errorMessage: $isValid ? null : 'Essential vBulletin 3/4 tables missing: ' . implode(', ', $missing)
        );
    }

    public function analyzeInventory(SourceConnectionInterface $source): InventoryAnalysisResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);

        $counts = [
            'users' => $this->countSafe($source, $prefix . 'user', 'user'),
            'forums' => $this->countSafe($source, $prefix . 'forum', 'forum'),
            'threads' => $this->countSafe($source, $prefix . 'thread', 'thread'),
            'posts' => $this->countSafe($source, $prefix . 'post', 'post'),
            'direct_messages' => $this->countSafe($source, $prefix . 'pm', 'pm', $prefix . 'pmtext', 'pmtext'),
            'attachments' => $this->countSafe($source, $prefix . 'attachment', 'attachment'),
            'polls' => $this->countSafe($source, $prefix . 'poll', 'poll'),
            'reactions' => $this->countSafe($source, $prefix . 'reputation', 'reputation'),
            'subscriptions' => $this->countSafe($source, $prefix . 'subscribethread', 'subscribethread'),
            'moderation' => $this->countSafe($source, $prefix . 'userban', 'userban'),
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
            storagePaths: ['customavatars', 'attachments'],
            customFields: []
        );
    }

    public function getRuleCatalog(): PluginRuleCatalog
    {
        return VBulletin34PluginRuleCatalog::create();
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
        return new VBulletin34StreamReader($entityType, $source, $prefix, $options);
    }

    private function detectPrefix(array $tables): string
    {
        foreach ($tables as $table) {
            if (str_ends_with($table, 'user') && $table !== 'user') {
                return substr($table, 0, -4);
            }
        }
        return '';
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
