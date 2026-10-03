<?php

declare(strict_types=1);

namespace Tests\Integration\Mail;

use App\Database\Connection;
use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailRenderer;
use App\Mail\Application\Services\MailTemplateService;
use App\Mail\Application\Services\TemplatedMailSender;
use App\Mail\Infrastructure\Persistence\DatabaseMailAssignmentRepository;
use App\Mail\Infrastructure\Persistence\DatabaseMailTemplateRepository;
use Tests\Support\ArrayMailer;
use PHPUnit\Framework\TestCase;

final class TemplatedMailSenderIntegrationTest extends TestCase
{
    private Connection $connection;
    private ArrayMailer $mailer;
    private TemplatedMailSender $sender;

    protected function setUp(): void
    {
        parent::setUp();
        $pdo = new \PDO('sqlite::memory:');
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->connection = new Connection($pdo);

        $pdo->exec('CREATE TABLE mail_templates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_id VARCHAR(64) DEFAULT "default",
            name VARCHAR(191) NOT NULL,
            purpose VARCHAR(64) NOT NULL,
            layout_id VARCHAR(64) DEFAULT "minimal",
            draft_version_id INTEGER NULL,
            published_version_id INTEGER NULL,
            is_system TINYINT DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE mail_template_versions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            template_id INTEGER NOT NULL,
            version INTEGER DEFAULT 1,
            layout_id VARCHAR(64) DEFAULT "minimal",
            schema_version INTEGER DEFAULT 1,
            subject_translations TEXT NOT NULL,
            preheader_translations TEXT NULL,
            documents TEXT NOT NULL,
            is_published TINYINT DEFAULT 0,
            published_at DATETIME NULL,
            created_by INTEGER NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');

        $pdo->exec('CREATE TABLE mail_template_assignments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_id VARCHAR(64) DEFAULT "default",
            purpose VARCHAR(64) NOT NULL,
            template_id INTEGER NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )');

        $registry = new MailRegistry();
        $discoverer = new MailAutoDiscoverer();
        $discoverer->discover($registry);

        $brandingResolver = new MailBrandingResolver();
        $renderer = new MailRenderer($registry, $brandingResolver);
        $templateRepo = new DatabaseMailTemplateRepository($this->connection);
        $assignmentRepo = new DatabaseMailAssignmentRepository($this->connection);

        $templateService = new MailTemplateService(
            templateRepo: $templateRepo,
            assignmentRepo: $assignmentRepo,
            registry: $registry,
            renderer: $renderer
        );
        $templateService->ensureDefaultTemplates('default');

        $this->mailer = new ArrayMailer();
        $this->sender = new TemplatedMailSender(
            mailer: $this->mailer,
            renderer: $renderer,
            registry: $registry,
            templateRepo: $templateRepo,
            assignmentRepo: $assignmentRepo
        );
    }

    public function testSendPasswordResetEmail(): void
    {
        $sent = $this->sender->send('password_reset', 'user@example.com', [
            'username' => 'User1',
            'reset_url' => 'https://forum.test/reset?token=test_tok',
            'action_url' => 'https://forum.test/reset?token=test_tok',
            'app_name' => 'Forum',
        ], 'tr');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('user@example.com', $this->mailer->sent[0]['to']);
        self::assertStringContainsString('https://forum.test/reset?token=test_tok', $this->mailer->sent[0]['body']);
    }

    public function testSendEmailVerificationEmail(): void
    {
        $sent = $this->sender->send('email_verification', 'newuser@example.com', [
            'username' => 'NewUser',
            'verification_url' => 'https://forum.test/verify?token=verify_tok',
            'action_url' => 'https://forum.test/verify?token=verify_tok',
            'app_name' => 'Forum',
        ], 'en');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('newuser@example.com', $this->mailer->sent[0]['to']);
    }

    public function testSendEmailChangeConfirmation(): void
    {
        $sent = $this->sender->send('email_change', 'target@example.com', [
            'username' => 'UserOld',
            'confirm_url' => 'https://forum.test/confirm?token=confirm_tok',
            'action_url' => 'https://forum.test/confirm?token=confirm_tok',
            'new_email' => 'target@example.com',
            'app_name' => 'Forum',
        ], 'de');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('target@example.com', $this->mailer->sent[0]['to']);
    }

    public function testSendNewsletterBroadcast(): void
    {
        $recipients = ['sub1@example.com', 'sub2@example.com'];
        $sent = $this->sender->send('newsletter', $recipients, [
            'title' => 'Weekly News',
            'content' => '<p>Exciting updates!</p>',
            'unsubscribe_url' => 'https://forum.test/unsub/token123',
            'app_name' => 'Forum',
        ], 'en');

        self::assertTrue($sent);
        self::assertCount(2, $this->mailer->sent);
    }

    public function testSendNotificationEmail(): void
    {
        $sent = $this->sender->send('notification', 'member@example.com', [
            'title' => 'New Reply to Your Thread',
            'message' => 'Someone replied to your thread.',
            'action_url' => 'https://forum.test/thread/42',
            'app_name' => 'Forum',
        ], 'tr');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
        self::assertStringContainsString('New Reply to Your Thread', $this->mailer->sent[0]['body']);
        self::assertStringContainsString('Forum', $this->mailer->sent[0]['subject']);
    }

    public function testSendDigestEmail(): void
    {
        $sent = $this->sender->send('digest', 'digestuser@example.com', [
            'frequency' => 'Günlük',
            'notifications_count' => 3,
            'threads_count' => 5,
            'summary_html' => '<p>Daily overview contents</p>',
            'forum_url' => 'https://forum.test',
            'app_name' => 'Forum',
        ], 'tr');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
    }

    public function testSendDiagnosticMailTest(): void
    {
        $sent = $this->sender->send('mail_test', 'admin@example.com', [
            'subject' => 'Test Subject',
            'message' => 'Diagnostic mail check body',
            'test_time' => '2026-10-01 12:00:00',
            'recipient' => 'admin@example.com',
            'app_name' => 'Forum',
        ], 'tr');

        self::assertTrue($sent);
        self::assertCount(1, $this->mailer->sent);
        self::assertStringContainsString('Diagnostic mail check body', $this->mailer->sent[0]['body']);
    }

    public function testInvalidRecipientEmailReturnsFalse(): void
    {
        $sent = $this->sender->send('mail_test', 'not-an-email', [
            'subject' => 'Test',
            'message' => 'Body',
        ]);

        self::assertFalse($sent);
        self::assertCount(0, $this->mailer->sent);
    }
}
