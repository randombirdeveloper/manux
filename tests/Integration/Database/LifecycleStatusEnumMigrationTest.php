<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Report;
use App\Domain\Entities\Tenant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\TopicDraft;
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
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LifecycleStatusEnumMigrationTest extends TestCase
{
    private function createSqlitePdoWithLegacyTables(): PDO
    {
        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $pdo->exec("CREATE TABLE user_friendships (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            requester_id INT NOT NULL,
            addressee_id INT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at TEXT,
            updated_at TEXT
        )");

        $pdo->exec("CREATE TABLE tenants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug VARCHAR(64) NOT NULL,
            name VARCHAR(255) NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at TEXT,
            updated_at TEXT
        )");

        $pdo->exec("CREATE TABLE tenant_memberships (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_id INT NOT NULL,
            user_id INT NOT NULL,
            role_id INT NOT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'active',
            created_at TEXT,
            updated_at TEXT
        )");

        $pdo->exec("CREATE TABLE reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            reporter_id INT NOT NULL,
            target_type VARCHAR(32) NOT NULL,
            target_id INT NOT NULL,
            reason TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE webhooks (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            url TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE outbox_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_type VARCHAR(100) NOT NULL,
            payload TEXT NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'pending',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE attachments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE thread_drafts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT NOT NULL,
            title VARCHAR(255),
            content TEXT,
            status VARCHAR(32) NOT NULL DEFAULT 'saved',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE user_warnings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT NOT NULL,
            moderator_id INT NOT NULL,
            reason TEXT NOT NULL,
            points INT NOT NULL DEFAULT 1,
            status VARCHAR(20) NOT NULL DEFAULT 'active',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE newsletter_campaigns (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            subject VARCHAR(255) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'completed',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE saved_searches (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT NOT NULL,
            query VARCHAR(255) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'active',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE knowledge_guides (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_id INT NOT NULL,
            author_id INT NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'draft',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE knowledge_guide_revisions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            guide_id INT NOT NULL,
            title VARCHAR(255) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'draft',
            created_at TEXT
        )");

        $pdo->exec("CREATE TABLE notification_deliveries (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            notification_id INT NOT NULL,
            channel VARCHAR(32) NOT NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'sent',
            created_at TEXT
        )");

        return $pdo;
    }

    private function getMigrationInstance(): object
    {
        return \App\Core\FileLoader::load(dirname(__DIR__, 3) . '/database/migrations/113_convert_lifecycle_statuses_to_numeric_enums.php');
    }

    public function testPreValidationAbortsWhenUnrecognizedStatusPresent(): void
    {
        $pdo = $this->createSqlitePdoWithLegacyTables();
        $migration = $this->getMigrationInstance();

        
        $pdo->exec("INSERT INTO reports (reporter_id, target_type, target_id, reason, status) VALUES (1, 'thread', 10, 'Valid spam report', 'pending')");

        
        $pdo->exec("INSERT INTO attachments (user_id, file_name, status) VALUES (1, 'bad.jpg', 'corrupted_status_xyz')");

        $thrown = false;
        try {
            $migration->up($pdo);
        } catch (RuntimeException $e) {
            $thrown = true;
            self::assertStringContainsString('attachments', $e->getMessage());
            self::assertStringContainsString('corrupted_status_xyz', $e->getMessage());
            self::assertStringContainsString('Automatic fallback to default is forbidden', $e->getMessage());
        }

        self::assertTrue($thrown, 'Migration should have thrown RuntimeException during pre-validation.');

        
        $reportStatus = $pdo->query("SELECT status FROM reports WHERE id = 1")->fetchColumn();
        self::assertSame('pending', $reportStatus, 'Pre-validation must stop conversion before mutating other tables.');
    }

    public function testPreValidationRejectsNullStatus(): void
    {
        $pdo = $this->createSqlitePdoWithLegacyTables();
        $migration = $this->getMigrationInstance();

        $pdo->exec("DROP TABLE tenants");
        $pdo->exec("CREATE TABLE tenants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug VARCHAR(64) NOT NULL,
            name VARCHAR(255) NOT NULL,
            status VARCHAR(30) NULL,
            created_at TEXT,
            updated_at TEXT
        )");
        $pdo->exec("INSERT INTO tenants (slug, name, status) VALUES ('test', 'Test', NULL)");

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("Table 'tenants' contains NULL status value");
        $migration->up($pdo);
    }

    public function testDistinctSavedAndActiveStatusesPreservedInTopicDrafts(): void
    {
        $pdo = $this->createSqlitePdoWithLegacyTables();
        $migration = $this->getMigrationInstance();

        $pdo->exec("INSERT INTO thread_drafts (user_id, title, content, status) VALUES (1, 'Draft 1', 'Saved content', 'saved')");
        $pdo->exec("INSERT INTO thread_drafts (user_id, title, content, status) VALUES (2, 'Draft 2', 'Active content', 'active')");
        $pdo->exec("INSERT INTO thread_drafts (user_id, title, content, status) VALUES (3, 'Draft 3', 'Published content', 'published')");
        $pdo->exec("INSERT INTO thread_drafts (user_id, title, content, status) VALUES (4, 'Draft 4', 'Discarded content', 'discarded')");

        $migration->up($pdo);

        $savedRow = $pdo->query("SELECT status FROM thread_drafts WHERE id = 1")->fetchColumn();
        $activeRow = $pdo->query("SELECT status FROM thread_drafts WHERE id = 2")->fetchColumn();
        $publishedRow = $pdo->query("SELECT status FROM thread_drafts WHERE id = 3")->fetchColumn();
        $discardedRow = $pdo->query("SELECT status FROM thread_drafts WHERE id = 4")->fetchColumn();

        self::assertSame(TopicDraftStatus::SAVED->value, (int)$savedRow, "'saved' must map to TopicDraftStatus::SAVED (0)");
        self::assertSame(TopicDraftStatus::ACTIVE->value, (int)$activeRow, "'active' must map to TopicDraftStatus::ACTIVE (1)");
        self::assertSame(TopicDraftStatus::PUBLISHED->value, (int)$publishedRow, "'published' must map to TopicDraftStatus::PUBLISHED (2)");
        self::assertSame(TopicDraftStatus::DISCARDED->value, (int)$discardedRow, "'discarded' must map to TopicDraftStatus::DISCARDED (3)");

        self::assertNotSame($savedRow, $activeRow, "'saved' and 'active' draft statuses must NEVER be collapsed or merged!");

        
        $migration->down($pdo);

        $savedDown = $pdo->query("SELECT status FROM thread_drafts WHERE id = 1")->fetchColumn();
        $activeDown = $pdo->query("SELECT status FROM thread_drafts WHERE id = 2")->fetchColumn();

        self::assertSame('saved', $savedDown);
        self::assertSame('active', $activeDown);
    }

    public function testUpgradeAndRollbackPreservesAllStatusesAcrossAllTables(): void
    {
        $pdo = $this->createSqlitePdoWithLegacyTables();
        $migration = $this->getMigrationInstance();

        
        $testData = [
            'user_friendships' => ['pending' => FriendshipStatus::PENDING->value, 'accepted' => FriendshipStatus::ACCEPTED->value, 'rejected' => FriendshipStatus::REJECTED->value, 'blocked' => FriendshipStatus::BLOCKED->value],
            'tenants' => ['inactive' => TenantStatus::INACTIVE->value, 'active' => TenantStatus::ACTIVE->value, 'suspended' => TenantStatus::SUSPENDED->value, 'archived' => TenantStatus::ARCHIVED->value],
            'tenant_memberships' => ['pending' => TenantMembershipStatus::PENDING->value, 'active' => TenantMembershipStatus::ACTIVE->value, 'suspended' => TenantMembershipStatus::SUSPENDED->value, 'revoked' => TenantMembershipStatus::REVOKED->value],
            'reports' => ['pending' => ReportStatus::PENDING->value, 'investigating' => ReportStatus::INVESTIGATING->value, 'resolved' => ReportStatus::RESOLVED->value, 'dismissed' => ReportStatus::DISMISSED->value],
            'webhooks' => ['inactive' => WebhookStatus::INACTIVE->value, 'active' => WebhookStatus::ACTIVE->value, 'disabled' => WebhookStatus::INACTIVE->value, 'enabled' => WebhookStatus::ACTIVE->value],
            'outbox_messages' => ['pending' => OutboxStatus::PENDING->value, 'processed' => OutboxStatus::PROCESSED->value, 'failed' => OutboxStatus::FAILED->value],
            'attachments' => ['pending' => AttachmentStatus::PENDING->value, 'active' => AttachmentStatus::ACTIVE->value, 'rejected' => AttachmentStatus::REJECTED->value, 'deleted' => AttachmentStatus::DELETED->value],
            'thread_drafts' => ['saved' => TopicDraftStatus::SAVED->value, 'active' => TopicDraftStatus::ACTIVE->value, 'published' => TopicDraftStatus::PUBLISHED->value, 'discarded' => TopicDraftStatus::DISCARDED->value],
            'user_warnings' => ['pending' => WarningStatus::PENDING->value, 'active' => WarningStatus::ACTIVE->value, 'expired' => WarningStatus::EXPIRED->value, 'revoked' => WarningStatus::REVOKED->value],
            'newsletter_campaigns' => ['draft' => NewsletterCampaignStatus::DRAFT->value, 'queued' => NewsletterCampaignStatus::QUEUED->value, 'sending' => NewsletterCampaignStatus::SENDING->value, 'completed' => NewsletterCampaignStatus::COMPLETED->value, 'failed' => NewsletterCampaignStatus::FAILED->value],
            'saved_searches' => ['disabled' => SavedSearchStatus::DISABLED->value, 'inactive' => SavedSearchStatus::DISABLED->value, 'active' => SavedSearchStatus::ACTIVE->value, 'paused' => SavedSearchStatus::PAUSED->value],
            'knowledge_guides' => ['draft' => KnowledgeGuideStatus::DRAFT->value, 'review' => KnowledgeGuideStatus::REVIEW->value, 'published' => KnowledgeGuideStatus::PUBLISHED->value, 'rejected' => KnowledgeGuideStatus::REJECTED->value, 'archived' => KnowledgeGuideStatus::ARCHIVED->value],
            'knowledge_guide_revisions' => ['draft' => KnowledgeGuideRevisionStatus::DRAFT->value, 'review' => KnowledgeGuideRevisionStatus::REVIEW->value, 'published' => KnowledgeGuideRevisionStatus::PUBLISHED->value, 'rejected' => KnowledgeGuideRevisionStatus::REJECTED->value, 'archived' => KnowledgeGuideRevisionStatus::ARCHIVED->value],
            'notification_deliveries' => ['pending' => NotificationDeliveryStatus::PENDING->value, 'sent' => NotificationDeliveryStatus::SENT->value, 'failed' => NotificationDeliveryStatus::FAILED->value, 'skipped' => NotificationDeliveryStatus::SKIPPED->value],
        ];

        $insertedCounts = [];

        foreach ($testData as $table => $statusMap) {
            $insertedCounts[$table] = count($statusMap);
            foreach ($statusMap as $strStatus => $expectedInt) {
                switch ($table) {
                    case 'user_friendships':
                        $pdo->exec("INSERT INTO user_friendships (requester_id, addressee_id, status) VALUES (1, 2, '{$strStatus}')");
                        break;
                    case 'tenants':
                        $pdo->exec("INSERT INTO tenants (slug, name, status) VALUES ('t-{$strStatus}', 'T {$strStatus}', '{$strStatus}')");
                        break;
                    case 'tenant_memberships':
                        $pdo->exec("INSERT INTO tenant_memberships (tenant_id, user_id, role_id, status) VALUES (1, 1, 1, '{$strStatus}')");
                        break;
                    case 'reports':
                        $pdo->exec("INSERT INTO reports (reporter_id, target_type, target_id, reason, status) VALUES (1, 'post', 1, 'Reason', '{$strStatus}')");
                        break;
                    case 'webhooks':
                        $pdo->exec("INSERT INTO webhooks (name, url, status) VALUES ('hook', 'https://example.com', '{$strStatus}')");
                        break;
                    case 'outbox_messages':
                        $pdo->exec("INSERT INTO outbox_messages (event_type, payload, status) VALUES ('event', '{}', '{$strStatus}')");
                        break;
                    case 'attachments':
                        $pdo->exec("INSERT INTO attachments (user_id, file_name, status) VALUES (1, 'file.txt', '{$strStatus}')");
                        break;
                    case 'thread_drafts':
                        $pdo->exec("INSERT INTO thread_drafts (user_id, title, content, status) VALUES (1, 'Draft', 'Content', '{$strStatus}')");
                        break;
                    case 'user_warnings':
                        $pdo->exec("INSERT INTO user_warnings (user_id, moderator_id, reason, status) VALUES (1, 2, 'Reason', '{$strStatus}')");
                        break;
                    case 'newsletter_campaigns':
                        $pdo->exec("INSERT INTO newsletter_campaigns (subject, status) VALUES ('Subject', '{$strStatus}')");
                        break;
                    case 'saved_searches':
                        $pdo->exec("INSERT INTO saved_searches (user_id, query, status) VALUES (1, 'search', '{$strStatus}')");
                        break;
                    case 'knowledge_guides':
                        $pdo->exec("INSERT INTO knowledge_guides (category_id, author_id, status) VALUES (1, 1, '{$strStatus}')");
                        break;
                    case 'knowledge_guide_revisions':
                        $pdo->exec("INSERT INTO knowledge_guide_revisions (guide_id, title, status) VALUES (1, 'Title', '{$strStatus}')");
                        break;
                    case 'notification_deliveries':
                        $pdo->exec("INSERT INTO notification_deliveries (notification_id, channel, status) VALUES (1, 'email', '{$strStatus}')");
                        break;
                }
            }
        }

        
        $migration->up($pdo);

        
        foreach ($testData as $table => $statusMap) {
            $totalInTable = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            self::assertSame($insertedCounts[$table], $totalInTable, "Row count in '{$table}' must be preserved after UP");

            foreach ($statusMap as $strStatus => $expectedInt) {
                $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `status` = {$expectedInt}")->fetchColumn();
                self::assertGreaterThanOrEqual(1, $count, "Table '{$table}' must contain status integer {$expectedInt} for legacy string '{$strStatus}'");
            }
        }

        
        $migration->down($pdo);

        
        foreach ($testData as $table => $statusMap) {
            $totalInTable = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            self::assertSame($insertedCounts[$table], $totalInTable, "Row count in '{$table}' must be preserved after DOWN");

            
            $remainingInts = (int)$pdo->query("SELECT COUNT(*) FROM `{$table}` WHERE `status` GLOB '[0-9]*'")->fetchColumn();
            self::assertSame(0, $remainingInts, "No integer values should remain in '{$table}' after DOWN rollback");
        }
    }

    public function testMariaDbMigrationUpAndDownIfAvailable(): void
    {
        $dbHost = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
        $dbPort = (int)($_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: 3306);
        $dbUser = $_ENV['DB_USERNAME'] ?? getenv('DB_USERNAME') ?: 'forum_user';
        $dbPass = $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'forum_secret';
        $testDb = $_ENV['DB_DATABASE'] ?? getenv('DB_DATABASE') ?: 'manux_test';

        try {
            $pdo = new PDO("mysql:host={$dbHost};port={$dbPort};dbname={$testDb};charset=utf8mb4", $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
        } catch (\Throwable $e) {
            self::markTestSkipped('MariaDB connection not available for migration test: ' . $e->getMessage());
        }

        $migration = $this->getMigrationInstance();

        
        $migration->up($pdo);

        
        $stmt = $pdo->query("SELECT DATA_TYPE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$testDb}' AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'status'");
        $col = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        self::assertNotNull($col);
        self::assertSame('int', strtolower((string)$col['DATA_TYPE']));
        self::assertSame('0', (string)$col['COLUMN_DEFAULT']);

        
        $stmt = $pdo->query("SELECT DATA_TYPE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$testDb}' AND TABLE_NAME = 'attachments' AND COLUMN_NAME = 'status'");
        $col = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        self::assertNotNull($col);
        self::assertSame('int', strtolower((string)$col['DATA_TYPE']));
        self::assertSame('1', (string)$col['COLUMN_DEFAULT']);

        
        $migration->down($pdo);

        $stmt = $pdo->query("SELECT DATA_TYPE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$testDb}' AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'status'");
        $col = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        self::assertNotNull($col);
        self::assertSame('varchar', strtolower((string)$col['DATA_TYPE']));
        self::assertSame('pending', trim((string)$col['COLUMN_DEFAULT'], "'"));

        
        $migration->up($pdo);

        $stmt = $pdo->query("SELECT DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '{$testDb}' AND TABLE_NAME = 'reports' AND COLUMN_NAME = 'status'");
        $col = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
        self::assertSame('int', strtolower((string)$col['DATA_TYPE']));
    }
}
