<?php

declare(strict_types=1);

namespace Manux\Extension\MigrationXenForo\Adapter;

use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\InventoryAnalysisResult;
use App\Modules\Migration\Domain\DTO\PluginRuleCatalog;
use App\Modules\Migration\Domain\DTO\SchemaDetectionResult;
use Manux\Extension\MigrationXenForo\Reader\XenForoStreamReader;
use Manux\Extension\MigrationXenForo\Rules\XenForoPluginRuleCatalog;

final class XenForoSourceAdapter implements MigrationSourceAdapterInterface
{
    private const STANDARD_TABLES = [
        'activity_summary_definition', 'admin', 'admin_navigation', 'admin_permission',
        'advertising', 'advertising_position', 'api_key', 'api_scope', 'attachment',
        'attachment_data', 'ban_email', 'bb_code', 'bb_code_media_site', 'bookmark_item',
        'captcha_question', 'category', 'change_log', 'connected_account_provider',
        'content_type_field', 'conversation_master', 'conversation_message',
        'conversation_recipient', 'conversation_user', 'cron_entry', 'edit_history',
        'email_bounce_log', 'error_log', 'feed', 'file_check', 'find_new',
        'find_new_default', 'flood_check', 'forum', 'forum_prefix', 'forum_prompt',
        'forum_read', 'forum_watch', 'help_page', 'image_proxy', 'ip', 'job',
        'language', 'link_forum', 'link_proxy', 'login_attempt', 'mail_queue',
        'member_stat', 'moderator', 'moderator_content', 'moderator_log',
        'navigation', 'news_feed', 'node', 'node_type', 'notice', 'notice_dismissed',
        'oauth_client', 'option', 'option_group', 'page', 'payment_profile',
        'payment_provider', 'permission', 'permission_cache_content', 'permission_entry',
        'permission_entry_content', 'poll', 'poll_response', 'poll_vote', 'post',
        'profile_post', 'profile_post_comment', 'reaction', 'reaction_content',
        'registration_field', 'report', 'report_comment', 'route', 'route_filter',
        'search', 'session', 'session_activity', 'smilie', 'spam_cleaner_log',
        'spam_trigger_log', 'stats', 'style', 'style_property', 'tag', 'tag_content',
        'template', 'template_history', 'template_modification', 'thread',
        'thread_field', 'thread_prefix', 'thread_prompt', 'thread_read',
        'thread_reply_ban', 'thread_user_post', 'thread_watch', 'trophy',
        'upgrade_job', 'upgrade_log', 'user', 'user_alert', 'user_alert_opt_out',
        'user_authenticate', 'user_ban', 'user_change_temp', 'user_confirmation',
        'user_connected_account', 'user_field', 'user_follow', 'user_group',
        'user_group_change', 'user_group_promotion', 'user_group_promotion_log',
        'user_ignored', 'user_option', 'user_privacy', 'user_profile',
        'user_push_subscription', 'user_remember', 'user_title_ladder',
        'user_tfa', 'user_upgrade', 'user_upgrade_active', 'user_upgrade_expired',
        'warning', 'warning_action', 'warning_action_trigger', 'warning_definition'
    ];

    public function getPlatformId(): string
    {
        return 'xenforo';
    }

    public function getDisplayName(): string
    {
        return 'XenForo 2.x';
    }

    public function getSupportedVersions(): array
    {
        return ['2.0', '2.1', '2.2', '2.3', '2.*'];
    }

    public function detectSchema(SourceConnectionInterface $source): SchemaDetectionResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);
        $essential = ['user', 'node', 'thread', 'post'];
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
        $version = '2.2.x';
        $optionTable = in_array($prefix . 'option', $allTables, true) ? $prefix . 'option' : (in_array('option', $allTables, true) ? 'option' : null);

        if ($optionTable !== null) {
            try {
                $rows = $source->query("SELECT `option_value` FROM `{$optionTable}` WHERE `option_id` = 'currentVersionId' LIMIT 1");
                if (!empty($rows[0]['option_value'])) {
                    $version = (string)$rows[0]['option_value'];
                }
            } catch (\Throwable) {
                $version = '2.2.x';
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
            errorMessage: $isValid ? null : 'Essential XenForo tables missing: ' . implode(', ', $missing)
        );
    }

    public function analyzeInventory(SourceConnectionInterface $source): InventoryAnalysisResult
    {
        $allTables = $source->getTables();
        $prefix = $this->detectPrefix($allTables);

        $counts = [
            'users' => $this->countSafe($source, $prefix . 'user', 'user'),
            'forums' => $this->countSafe($source, $prefix . 'node', 'node', $prefix . 'forum', 'forum'),
            'threads' => $this->countSafe($source, $prefix . 'thread', 'thread'),
            'posts' => $this->countSafe($source, $prefix . 'post', 'post'),
            'direct_messages' => $this->countSafe($source, $prefix . 'conversation_message', 'conversation_message'),
            'attachments' => $this->countSafe($source, $prefix . 'attachment', 'attachment'),
            'polls' => $this->countSafe($source, $prefix . 'poll', 'poll'),
            'reactions' => $this->countSafe($source, $prefix . 'reaction_content', 'reaction_content'),
            'subscriptions' => $this->countSafe($source, $prefix . 'thread_watch', 'thread_watch'),
            'moderation' => $this->countSafe($source, $prefix . 'user_ban', 'user_ban'),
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

        $estimatedDiskBytes = $counts['attachments'] * 768000;

        return new InventoryAnalysisResult(
            counts: $counts,
            pluginsFound: array_values($pluginsFound),
            unknownTables: $unknownTables,
            estimatedDiskBytes: $estimatedDiskBytes,
            storagePaths: ['data', 'internal_data'],
            customFields: []
        );
    }

    public function getRuleCatalog(): PluginRuleCatalog
    {
        return XenForoPluginRuleCatalog::create();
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
        return new XenForoStreamReader($entityType, $source, $prefix, $options);
    }

    private function detectPrefix(array $tables): string
    {
        foreach ($tables as $table) {
            if (str_ends_with($table, 'user') && str_starts_with($table, 'xf_')) {
                return substr($table, 0, -4);
            }
        }
        return 'xf_';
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
