<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Infrastructure\Persistence;

use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldIncident;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;
use App\Plugins\ContentShieldPlugin\Domain\ShieldWhitelistEntry;

trait PdoShieldHydratorTrait
{
    private function hydrateRule(array $row): ShieldRule
    {
        return new ShieldRule(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            categoryId: (int)$row['category_id'],
            pattern: (string)$row['pattern'],
            matchType: (string)($row['match_type'] ?? 'normalized'),
            severityOverride: $row['severity_override'] !== null ? (int)$row['severity_override'] : null,
            isActive: !empty($row['is_active']),
            createdAt: (string)($row['created_at'] ?? '')
        );
    }

    private function hydrateCategory(array $row): ShieldCategory
    {
        return new ShieldCategory(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            name: (string)$row['name'],
            slug: (string)$row['slug'],
            defaultAction: (string)($row['default_action'] ?? 'warning_card'),
            severity: (int)($row['severity'] ?? 5),
            badgeColor: (string)($row['badge_color'] ?? 'rose'),
            isActive: !empty($row['is_active']),
            createdAt: (string)($row['created_at'] ?? '')
        );
    }

    private function hydrateWhitelist(array $row): ShieldWhitelistEntry
    {
        return new ShieldWhitelistEntry(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            word: (string)$row['word'],
            reason: $row['reason'] !== null ? (string)$row['reason'] : null,
            createdAt: (string)($row['created_at'] ?? '')
        );
    }

    private function hydrateIncident(array $row): ShieldIncident
    {
        return new ShieldIncident(
            id: (int)$row['id'],
            tenantId: (string)$row['tenant_id'],
            contentType: (string)$row['content_type'],
            contentId: (int)$row['content_id'],
            userId: $row['user_id'] !== null ? (int)$row['user_id'] : null,
            matchedRuleId: $row['matched_rule_id'] !== null ? (int)$row['matched_rule_id'] : null,
            matchedWord: (string)$row['matched_word'],
            originalSnippet: (string)$row['original_snippet'],
            actionTaken: (string)$row['action_taken'],
            status: (string)($row['status'] ?? 'pending'),
            createdAt: (string)($row['created_at'] ?? '')
        );
    }
}
