<?php

declare(strict_types=1);

use App\Database\Migration;
use App\Domain\Enums\AttachmentStatus;
use App\Domain\Enums\FriendshipStatus;
use App\Domain\Enums\KnowledgeGuideRevisionStatus;
use App\Domain\Enums\KnowledgeGuideStatus;
use App\Domain\Enums\NewsletterCampaignStatus;
use App\Domain\Enums\NotificationDeliveryStatus;
use App\Domain\Enums\OutboxStatus;
use App\Domain\Enums\ReportStatus;
use App\Domain\Enums\SavedSearchStatus;
use App\Domain\Enums\TenantMembershipStatus;
use App\Domain\Enums\TenantStatus;
use App\Domain\Enums\TopicDraftStatus;
use App\Domain\Enums\UserStatus;
use App\Domain\Enums\WarningStatus;
use App\Domain\Enums\WebhookStatus;

return new class extends Migration {
    public function up(object $pdo): void
    {
        assert($pdo instanceof \PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $tableDefinitions = $this->getTableDefinitions();

        
        
        $this->preValidateAll($pdo, $tableDefinitions);

        
        $isSqlite = $this->driver($pdo) === 'sqlite';
        $castExpr = $isSqlite ? "CAST(`status` AS TEXT)" : "CAST(`status` AS CHAR)";

        foreach ($tableDefinitions as $table => $def) {
            if (!$this->hasTable($pdo, $table) || !$this->hasColumn($pdo, $table, 'status')) {
                continue;
            }

            $forwardMap = $this->buildForwardMap($def);

            foreach ($forwardMap as $strVal => $intVal) {
                $stmt = $pdo->prepare("UPDATE `{$table}` SET `status` = :intVal WHERE {$castExpr} = :strVal");
                if ($stmt !== false) {
                    $stmt->execute([
                        'intVal' => $intVal,
                        'strVal' => $strVal,
                    ]);
                }
            }

            if (!$isSqlite && empty($def['skip_alter'])) {
                $defaultInt = (int)$def['default_int'];
                $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `status` INT NOT NULL DEFAULT {$defaultInt}");
            }
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof \PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        $tableDefinitions = $this->getTableDefinitions();
        $isSqlite = $this->driver($pdo) === 'sqlite';
        $castExpr = $isSqlite ? "CAST(`status` AS TEXT)" : "CAST(`status` AS CHAR)";

        foreach ($tableDefinitions as $table => $def) {
            if (!$this->hasTable($pdo, $table) || !$this->hasColumn($pdo, $table, 'status')) {
                continue;
            }

            if (!$isSqlite && empty($def['skip_alter'])) {
                $length = (int)$def['length'];
                $defaultStr = (string)$def['default_str'];
                $pdo->exec("ALTER TABLE `{$table}` MODIFY COLUMN `status` VARCHAR({$length}) NOT NULL DEFAULT '{$defaultStr}'");
            }

            $reverseMap = $this->buildReverseMap($def);

            foreach ($reverseMap as $intVal => $strVal) {
                $intValStr = (string)$intVal;
                $stmt = $pdo->prepare("UPDATE `{$table}` SET `status` = :strVal WHERE {$castExpr} = :intValStr");
                if ($stmt !== false) {
                    $stmt->execute([
                        'strVal' => $strVal,
                        'intValStr' => $intValStr,
                    ]);
                }
            }
        }
    }

    
    private function preValidateAll(object $pdo, array $tableDefinitions): void
    {
        assert($pdo instanceof \PDO || $pdo instanceof \App\Database\MemoryPdo || $pdo instanceof \App\Database\MigrationDatabase);
        foreach ($tableDefinitions as $table => $def) {
            if (!$this->hasTable($pdo, $table) || !$this->hasColumn($pdo, $table, 'status')) {
                continue;
            }

            
            $enumClass = $def['enum'];
            $validInts = $enumClass::values();
            $forwardMap = $this->buildForwardMap($def);

            $stmt = $pdo->query("SELECT DISTINCT `status` FROM `{$table}`");
            $rows = $stmt !== false ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

            foreach ($rows as $val) {
                if ($val === null) {
                    throw new RuntimeException("Migration pre-validation failed: Table '{$table}' contains NULL status value.");
                }

                $valStr = (string)$val;
                $valLower = strtolower(trim($valStr));

                if (is_int($val) || ctype_digit(ltrim($valStr, '-'))) {
                    $intVal = (int)$val;
                    if (!in_array($intVal, $validInts, true)) {
                        throw new RuntimeException(
                            "Migration pre-validation failed: Table '{$table}' contains unrecognized status integer '{$val}'. Automatic fallback to default is forbidden."
                        );
                    }
                    continue;
                }

                if (!isset($forwardMap[$valLower])) {
                    throw new RuntimeException(
                        "Migration pre-validation failed: Table '{$table}' contains unrecognized status value '{$val}'. Automatic fallback to default is forbidden."
                    );
                }
            }
        }
    }

    
    private function buildForwardMap(array $def): array
    {
        
        $enumClass = $def['enum'];
        $map = $enumClass::legacyStringMap();

        if (isset($def['extra_forward']) && is_array($def['extra_forward'])) {
            foreach ($def['extra_forward'] as $extraStr => $intVal) {
                $map[strtolower(trim((string)$extraStr))] = (int)$intVal;
            }
        }

        return $map;
    }

    
    private function buildReverseMap(array $def): array
    {
        
        $enumClass = $def['enum'];
        $map = $enumClass::intToLegacyStringMap();

        if (isset($def['extra_reverse']) && is_array($def['extra_reverse'])) {
            foreach ($def['extra_reverse'] as $intVal => $extraStr) {
                $map[(int)$intVal] = (string)$extraStr;
            }
        }

        return $map;
    }

    
    private function getTableDefinitions(): array
    {
        return [
            'user_friendships' => [
                'enum' => FriendshipStatus::class,
                'default_int' => 0,
                'default_str' => 'pending',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'tenants' => [
                'enum' => TenantStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 30,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'tenant_memberships' => [
                'enum' => TenantMembershipStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 30,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'reports' => [
                'enum' => ReportStatus::class,
                'default_int' => 0,
                'default_str' => 'pending',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'webhooks' => [
                'enum' => WebhookStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [
                    'disabled' => 0,
                    'enabled' => 1,
                ],
            ],
            'outbox_messages' => [
                'enum' => OutboxStatus::class,
                'default_int' => 0,
                'default_str' => 'pending',
                'length' => 50,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'attachments' => [
                'enum' => AttachmentStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'thread_drafts' => [
                'enum' => TopicDraftStatus::class,
                'default_int' => 0,
                'default_str' => 'saved',
                'length' => 32,
                'skip_alter' => false,
                
                'extra_forward' => [],
            ],
            'user_warnings' => [
                'enum' => WarningStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'newsletter_campaigns' => [
                'enum' => NewsletterCampaignStatus::class,
                'default_int' => 0,
                'default_str' => 'completed',
                'length' => 20,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'saved_searches' => [
                'enum' => SavedSearchStatus::class,
                'default_int' => 1,
                'default_str' => 'active',
                'length' => 32,
                'skip_alter' => false,
                'extra_forward' => [
                    'inactive' => 0,
                ],
            ],
            'knowledge_guides' => [
                'enum' => KnowledgeGuideStatus::class,
                'default_int' => 0,
                'default_str' => 'draft',
                'length' => 32,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'knowledge_guide_revisions' => [
                'enum' => KnowledgeGuideRevisionStatus::class,
                'default_int' => 0,
                'default_str' => 'draft',
                'length' => 32,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
            'notification_deliveries' => [
                'enum' => NotificationDeliveryStatus::class,
                'default_int' => 1,
                'default_str' => 'sent',
                'length' => 32,
                'skip_alter' => false,
                'extra_forward' => [],
            ],
        ];
    }
};
