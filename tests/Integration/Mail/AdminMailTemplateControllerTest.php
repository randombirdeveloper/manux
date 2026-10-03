<?php

declare(strict_types=1);

namespace Tests\Integration\Mail;

use App\Database\Connection;
use App\Http\Controllers\Admin\AdminMailTemplateController;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailBrandingResolver;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Application\Services\MailRenderer;
use App\Mail\Application\Services\MailTemplateService;
use App\Mail\Application\Services\TemplatedMailSender;
use App\Mail\Infrastructure\Persistence\DatabaseMailAssignmentRepository;
use App\Mail\Infrastructure\Persistence\DatabaseMailTemplateRepository;
use Tests\Support\ArrayMailer;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;

final class AdminMailTemplateControllerTest extends TestCase
{
    private Connection $connection;
    private AdminMailTemplateController $controller;
    private MailTemplateService $templateService;
    private DatabaseMailTemplateRepository $templateRepo;
    private DatabaseMailAssignmentRepository $assignmentRepo;
    private ArrayMailer $mailer;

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

        $this->templateService = new MailTemplateService(
            templateRepo: $this->templateRepo,
            assignmentRepo: $this->assignmentRepo,
            registry: $registry,
            renderer: $renderer
        );
        $this->templateService->ensureDefaultTemplates('default');

        $this->mailer = new ArrayMailer();
        $sender = new TemplatedMailSender(
            mailer: $this->mailer,
            renderer: $renderer,
            registry: $registry,
            templateRepo: $this->templateRepo,
            assignmentRepo: $this->assignmentRepo
        );

        $translator = new Translator('tr');
        $view = new TemplateEngine();
        $responder = new AdminResponder($view, $translator);

        $this->controller = new AdminMailTemplateController(
            templateService: $this->templateService,
            registry: $registry,
            sender: $sender,
            responder: $responder,
            translator: $translator
        );

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 1;
        $_SESSION['is_admin'] = 1;
    }

    public function testIndexRendersSuccessfully(): void
    {
        $request = new Psr7Request('GET', '/admin/mail-templates');
        $response = $this->controller->index($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('mail-templates', $body);
    }

    public function testCreateTemplateRedirectsToEditor(): void
    {
        $request = (new Psr7Request('POST', '/admin/mail-templates/create'))
            ->withParsedBody([
                'name' => 'Custom Card Template',
                'purpose' => 'password_reset',
                'layout_id' => 'card',
            ]);

        $response = $this->controller->create($request);

        self::assertSame(302, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        self::assertStringContainsString('/edit', $location);
    }

    public function testSaveDraftUpdatesVersion(): void
    {
        $all = $this->templateRepo->findAll('default');
        $tpl = $all[0];

        $request = (new Psr7Request('POST', '/admin/mail-templates/draft/' . $tpl->id, ['Content-Type' => 'application/json'], (string)json_encode([
            'layout_id' => 'minimal',
            'documents' => ['tr' => [['id' => 'b1', 'type' => 'button', 'props' => ['text' => 'Action', 'url' => '{{ action_url }}']]]],
            'subject_translations' => ['tr' => 'Updated Subject'],
            'preheader_translations' => ['tr' => 'Updated Preheader'],
        ])))->withAttribute('id', (string)$tpl->id);

        $response = $this->controller->saveDraft($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertTrue($data['success']);
        self::assertNotNull($data['version_id']);
    }

    public function testPublishPromotesDraft(): void
    {
        $all = $this->templateRepo->findAll('default');
        $tpl = $all[0];

        $request = (new Psr7Request('POST', '/admin/mail-templates/publish/' . $tpl->id, ['Content-Type' => 'application/json'], (string)json_encode([])))
            ->withAttribute('id', (string)$tpl->id);

        $response = $this->controller->publish($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertTrue($data['success']);
    }

    public function testPreviewRendersHtmlOutput(): void
    {
        $request = new Psr7Request('POST', '/admin/mail-templates/preview', ['Content-Type' => 'application/json'], (string)json_encode([
            'layout_id' => 'minimal',
            'purpose' => 'password_reset',
            'locale' => 'tr',
            'document' => [
                ['id' => 'b1', 'type' => 'heading', 'props' => ['text' => 'Preview Title', 'level' => 'h1']],
            ],
            'subject_translations' => ['tr' => 'Preview Subject'],
            'sample_data' => ['app_name' => 'PreviewApp'],
        ]));

        $response = $this->controller->preview($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('Preview Title', $body);
    }

    public function testSaveAssignmentsUpdatesSlotMappings(): void
    {
        $newTpl = $this->templateService->createTemplate('Alternative Reset', 'password_reset', 'card', 'default');

        $request = (new Psr7Request('POST', '/admin/mail-templates/assignments'))
            ->withParsedBody([
                'assignments' => [
                    'password_reset' => (string)$newTpl->id,
                ],
            ]);

        $response = $this->controller->assign($request);

        self::assertSame(302, $response->getStatusCode());
        $assignment = $this->assignmentRepo->getAssignment('password_reset', 'default');
        self::assertSame($newTpl->id, $assignment->template_id);
    }

    public function testSendTestDispatchesEmail(): void
    {
        $request = new Psr7Request('POST', '/admin/mail-templates/test', ['Content-Type' => 'application/json'], (string)json_encode([
            'recipient' => 'testrecipient@example.com',
            'purpose' => 'mail_test',
            'locale' => 'tr',
        ]));

        $response = $this->controller->sendTest($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertTrue($data['success']);
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('testrecipient@example.com', $this->mailer->sent[0]['to']);
    }
}
