<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationVBulletin56\Adapter;

use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;
use Manux\Extension\MigrationVBulletin56\Reader\VBulletin56StreamReader;
use Manux\Extension\MigrationVBulletin56\Rules\VBulletin56PluginRuleCatalog;

final class VBulletin56SourceAdapter implements MigrationSourceAdapterInterface
{
    private const STANDARD_TABLES = [
        'access', 'adminlog', 'adminmessage', 'administrator', 'announcement',
        'announcementread', 'apiclient', 'apilog', 'attach', 'attachmentpermission',
        'attachmenttype', 'attachmentviews', 'author', 'avatar', 'bbcode',
        'blog', 'blog_category', 'blog_categoryuser', 'blog_rate', 'blog_subscribeuser',
        'blog_text', 'blog_user', 'blog_usercss', 'channel', 'channelprefixset',
        'closure', 'contentchannel', 'contenttype', 'cpsession', 'cron',
        'cronlog', 'customavatar', 'customprofilepic', 'datastore', 'deletionlog',
        'editlog', 'event', 'eventhighlight', 'externalcache', 'faq',
        'filedata', 'forum', 'forumpermission', 'forumprefixset', 'forumread',
        'humanverify', 'hvanswer', 'hvquestion', 'icon', 'imagecategory',
        'imagecategorypermission', 'infraction', 'infractionban', 'infractiongroup',
        'infractionlevel', 'language', 'mailqueue', 'message', 'moderation',
        'moderator', 'moderatorlog', 'navigation', 'node', 'nodeview',
        'notice', 'notice_dismissed', 'packagedentry', 'page', 'passwordhistory',
        'paymentapi', 'paymentinfo', 'paymenttransaction', 'permission',
        'phrase', 'phrasetype', 'photo', 'poll', 'polloption', 'pollvote',
        'prefix', 'prefixset', 'profilefield', 'profilefieldcategory',
        'ranks', 'reminder', 'reputation', 'reputationlevel', 'rssfeed',
        'rsslog', 'searchintro', 'searchlog', 'session', 'setting',
        'settinggroup', 'sigparsed', 'sigpic', 'site', 'smilie', 'socialgroup',
        'socialgroupcategory', 'socialgroupmember', 'spamlog', 'stats', 'style',
        'stylevar', 'subscribediscussion', 'subscribeevent', 'subscribeforum',
        'subscribethread', 'subscription', 'subscriptionlog', 'subscriptionpermission',
        'tag', 'tagcontent', 'template', 'templatehistory', 'text', 'thread',
        'threadrate', 'threadread', 'threadviews', 'upgradelog', 'user',
        'useractivation', 'userban', 'userchangelog', 'usercss', 'usercsscache',
        'userfield', 'usergroup', 'usergroupleader', 'usergrouprequest',
        'userlist', 'usernote', 'userpromotion', 'usersession', 'userstats',
        'usertextfield', 'usertitle', 'video', 'widget', 'widgetchannel',
        'widgetdefinition', 'word'
    ];

    public function getPlatformId(): string
    {
        return 'vbulletin56';
    }

    public function getDisplayName(): string
    {
        return 'vBulletin 5.x / 6.x';
    }

    public function getSupportedVersions(): array
    {
        return ['5.5', '5.6', '5.7', '6.0', '5.*', '6.*'];
    }

    public function detectSchema(SourceConnectionInterface $source): SchemaDetectionResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);
        $essential = ['user', 'node', 'text'];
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
        $version = '5.6.x';
        $settingTable = in_array($prefix . 'setting', $allTables, true) ? $prefix . 'setting' : (in_array('setting', $allTables, true) ? 'setting' : null);

        if ($settingTable !== null) {
            try {
                $rows = $source->query("SELECT `value` FROM `{$settingTable}` WHERE `varname` = 'templateversion' LIMIT 1");
                if (!empty($rows[0]['value'])) {
                    $version = (string)$rows[0]['value'];
                }
            } catch (\Throwable) {
                $version = '5.6.x';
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
            errorMessage: $isValid ? null : 'Essential vBulletin 5/6 tables missing: ' . implode(', ', $missing)
        );
    }

    public function analyzeInventory(SourceConnectionInterface $source): InventoryAnalysisResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);

        $counts = [
            'users' => $this->countSafe($source, $prefix . 'user', 'user'),
            'forums' => $this->countSafe($source, $prefix . 'channel', 'channel', $prefix . 'node', 'node'),
            'threads' => $this->countSafe($source, $prefix . 'node', 'node'),
            'posts' => $this->countSafe($source, $prefix . 'text', 'text', $prefix . 'node', 'node'),
            'direct_messages' => $this->countSafe($source, $prefix . 'message', 'message'),
            'attachments' => $this->countSafe($source, $prefix . 'attach', 'attach', $prefix . 'filedata', 'filedata'),
            'polls' => $this->countSafe($source, $prefix . 'poll', 'poll'),
            'reactions' => $this->countSafe($source, $prefix . 'reputation', 'reputation'),
            'subscriptions' => $this->countSafe($source, $prefix . 'subscribediscussion', 'subscribediscussion'),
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

        $estimatedDiskBytes = $counts['attachments'] * 1024000;

        return new InventoryAnalysisResult(
            counts: $counts,
            pluginsFound: array_values($pluginsFound),
            unknownTables: $unknownTables,
            estimatedDiskBytes: $estimatedDiskBytes,
            storagePaths: ['filedata', 'attachments'],
            customFields: []
        );
    }

    public function getRuleCatalog(): PluginRuleCatalog
    {
        return VBulletin56PluginRuleCatalog::create();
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
        return new VBulletin56StreamReader($entityType, $source, $prefix, $options);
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
