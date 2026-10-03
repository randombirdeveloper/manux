<?php

declare(strict_types=1);

use App\Database\Migration;

return new class extends Migration {
    public function up(object $pdo): void
    {
        $defaultFlags = [
            'advanced_thread_moderation' => 0,
            'thread_subscription_levels' => 0,
            'auto_close_threads' => 0,
            'scheduled_publication' => 0,
            'activity_feed' => 0,
            'sub_communities' => 0,
            'wiki_posts' => 0,
            'thread_ratings' => 0,
            'notification_sounds' => 0,
            'badge_progress' => 0,
            'graphql_api' => 0,
            'reply_by_email' => 0,
        ];

        $now = date('Y-m-d H:i:s');
        $checkStmt = $pdo->prepare('SELECT COUNT(*) FROM feature_flags WHERE tenant_id = ? AND flag_name = ?');
        $insertStmt = $pdo->prepare('INSERT INTO feature_flags (tenant_id, flag_name, is_enabled, rollout_percentage, description_key, created_at, updated_at) VALUES (?, ?, ?, 100, ?, ?, ?)');

        foreach ($defaultFlags as $flagName => $isEnabled) {
            $checkStmt->execute(['default', $flagName]);
            if ((int)$checkStmt->fetchColumn() === 0) {
                $insertStmt->execute(['default', $flagName, $isEnabled, 'feature_flags.' . $flagName, $now, $now]);
            }
        }
    }

    public function down(object $pdo): void
    {
        $flagNames = [
            'advanced_thread_moderation',
            'thread_subscription_levels',
            'auto_close_threads',
            'scheduled_publication',
            'activity_feed',
            'sub_communities',
            'wiki_posts',
            'thread_ratings',
            'notification_sounds',
            'badge_progress',
            'graphql_api',
            'reply_by_email',
        ];

        $placeholders = implode(',', array_fill(0, count($flagNames), '?'));
        $stmt = $pdo->prepare("DELETE FROM feature_flags WHERE tenant_id = 'default' AND flag_name IN ({$placeholders})");
        $stmt->execute($flagNames);
    }
};
