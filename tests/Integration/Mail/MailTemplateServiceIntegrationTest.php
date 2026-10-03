<?php

declare(strict_types=1);

namespace Tests\Integration\Mail;

use App\Database\Connection;
use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailRenderer;
use App\Mail\Application\Services\MailTemplateService;
use App\Mail\Infrastructure\Persistence\DatabaseMailAssignmentRepository;
use App\Mail\Infrastructure\Persistence\DatabaseMailTemplateRepository;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MailTemplateServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private DatabaseMailTemplateRepository $templateRepo;
    private DatabaseMailAssignmentRepository $assignmentRepo;
    private MailTemplateService $service;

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

        $this->templateRepo = new DatabaseMailTemplateRepository($this->connection);
        $this->assignmentRepo = new DatabaseMailAssignmentRepository($this->connection);
        $this->service = new MailTemplateService(
            templateRepo: $this->templateRepo,
            assignmentRepo: $this->assignmentRepo,
            registry: $registry,
            renderer: $renderer
        );
    }

    public function testEnsureDefaultTemplatesCreatesSevenTemplates(): void
    {
        $this->service->ensureDefaultTemplates('default');

        $all = $this->templateRepo->findAll('default');
        self::assertCount(7, $all);

        $assignment = $this->assignmentRepo->getAssignment('password_reset', 'default');
        self::assertNotNull($assignment);
    }

    public function testSaveDraftCreatesAndUpdatesDraftVersion(): void
    {
        $template = $this->service->createTemplate('Custom Password Reset', 'password_reset', 'card', 'default');
        self::assertNotNull($template->id);

        $version = $this->service->saveDraft(
            templateId: $template->id,
            layoutId: 'card',
            subjectTranslations: ['tr' => 'Sifrenizi Sifirlayin'],
            preheaderTranslations: ['tr' => 'Onemli bildirim'],
            documents: ['tr' => [['id' => 'b1', 'type' => 'button', 'props' => ['text' => 'Reset', 'url' => '{{ reset_url }}']]]],
            userId: 1
        );

        self::assertNotNull($version->id);
        self::assertSame(0, $version->is_published);
        self::assertSame('card', $version->layout_id);
    }

    public function testPublishValidatesRequiredActionBlocks(): void
    {
        $template = $this->service->createTemplate('Invalid Reset Template', 'password_reset', 'card', 'default');

        $this->service->saveDraft(
            templateId: $template->id,
            layoutId: 'card',
            subjectTranslations: ['tr' => 'Subject'],
            preheaderTranslations: ['tr' => 'Preheader'],
            documents: ['tr' => [['id' => 'b1', 'type' => 'heading', 'props' => ['text' => 'No button here']]]],
            userId: 1
        );

        $this->expectException(InvalidArgumentException::class);
        $this->service->publishDraft($template->id, 1);
    }

    public function testPublishPromotesDraftToActiveVersion(): void
    {
        $template = $this->service->createTemplate('Valid Reset Template', 'password_reset', 'card', 'default');

        $this->service->saveDraft(
            templateId: $template->id,
            layoutId: 'card',
            subjectTranslations: ['tr' => 'Subject'],
            preheaderTranslations: ['tr' => 'Preheader'],
            documents: ['tr' => [['id' => 'b1', 'type' => 'button', 'props' => ['text' => 'Action', 'url' => '{{ reset_url }}']]]],
            userId: 1
        );

        $published = $this->service->publishDraft($template->id, 1);

        self::assertSame(1, $published->is_published);
        self::assertNotNull($published->published_at);

        $reloaded = $this->templateRepo->findById($template->id);
        self::assertSame($published->id, $reloaded->published_version_id);
    }

    public function testDeleteAssignedTemplateThrowsDomainException(): void
    {
        $this->service->ensureDefaultTemplates('default');
        $assignment = $this->assignmentRepo->getAssignment('password_reset', 'default');
        self::assertNotNull($assignment);

        $this->expectException(InvalidArgumentException::class);
        $this->service->deleteTemplate($assignment->template_id, 'default');
    }

    public function testDuplicateTemplateClonesDraft(): void
    {
        $this->service->ensureDefaultTemplates('default');
        $assignment = $this->assignmentRepo->getAssignment('password_reset', 'default');

        $duplicate = $this->service->duplicateTemplate($assignment->template_id, 1);

        self::assertNotSame($assignment->template_id, $duplicate->id);
        self::assertStringContainsString(__('mail_templates.duplicate_template'), $duplicate->name);
        self::assertSame('password_reset', $duplicate->purpose);
    }
}
