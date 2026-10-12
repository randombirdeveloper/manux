<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Web\ThreadWebController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadPrefixRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Validation\Validator;
use App\View\Components\Forum\BreadcrumbComponent;
use App\View\TemplateEngine;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeAuthorization;
use Tests\Support\FakeEntityStore;

final class ThreadComposerViewTest extends TestCase
{
    private FakeEntityStore $store;
    private Translator $translator;
    private TemplateEngine $view;
    private CommandBus $bus;
    private FakeAuthorization $auth;
    private ThreadWebController $controller;
    private int $initialObLevel;

    protected function setUp(): void
    {
        $this->initialObLevel = ob_get_level();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [
            'user' => [
                'id' => 1,
                'username' => 'testauthor',
                'role' => 'admin',
                'role_id' => 1,
            ],
            'username' => 'testauthor',
        ];

        $this->store = new FakeEntityStore();
        $this->translator = new Translator();
        $this->view = new TemplateEngine();
        $container = Container::getInstance();
        $container->instance(EntityStoreInterface::class, $this->store);

        $this->bus = new CommandBus($container, new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($this->store));
        $this->auth = new FakeAuthorization(true);
        $validator = new Validator($this->store);
        $outbox = new OutboxDispatcher(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->store));

        $threadRepo = new EntityManagerThreadRepository($this->store);
        $postRepo = new EntityManagerPostRepository($this->store);
        $userRepo = new EntityManagerUserRepository($this->store);
        $prefixRepo = new EntityManagerThreadPrefixRepository($this->store);
        $categoryRepo = new EntityManagerCategoryRepository($this->store);

        $this->bus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, $validator, $outbox, $postRepo, $prefixRepo));
        $this->bus->register(UpdateThreadCommand::class, new UpdateThreadHandler($threadRepo, $validator, $this->auth, $outbox, $this->translator, $prefixRepo));

        $cat = new Category();
        $cat->id = 1;
        $cat->name = 'Genel Tartışma';
        $cat->slug = 'genel-tartisma';
        $this->store->save($cat);

        $author = new User();
        $author->id = 1;
        $author->username = 'testauthor';
        $this->store->save($author);

        $thread = new Thread();
        $thread->id = 10;
        $thread->user_id = 1;
        $thread->category_id = 1;
        $thread->title = 'Var Olan Konu Başlığı';
        $thread->content = 'Var olan konu içeriği';
        $thread->is_pinned = false;
        $thread->is_locked = false;
        $this->store->save($thread);

        $this->controller = new ThreadWebController(
            threads: $threadRepo,
            translator: $this->translator,
            view: $this->view,
            commandBus: $this->bus,
            posts: $postRepo,
            categories: $categoryRepo,
            prefixes: $prefixRepo,
            authorization: $this->auth
        );
    }

    protected function tearDown(): void
    {
        while (ob_get_level() > $this->initialObLevel) {
            ob_end_clean();
        }
        $_SESSION = [];
    }

    public function testBreadcrumbComponentRendersCorrectStructureAndAriaCurrent(): void
    {
        $comp = new BreadcrumbComponent();

        $html1 = $comp->render(['show_home' => false], [
            'breadcrumbs' => [
                ['label' => 'Ana Sayfa', 'url' => '/', 'active' => false],
                ['label' => 'Yeni Konu', 'url' => '#', 'active' => true],
            ],
        ]);

        $this->assertStringContainsString('breadcrumb-bar', $html1);
        $this->assertStringContainsString('Ana Sayfa', $html1);
        $this->assertStringContainsString("href='/'", $html1);
        $this->assertStringContainsString('aria-current=\'page\'', $html1);
        $this->assertStringContainsString('<span itemprop=\'name\'>Yeni Konu</span>', $html1);
        $this->assertStringNotContainsString('href="#"', $html1);

        $html2 = $comp->render(['show_home' => false], [
            'breadcrumbs' => [
                ['label' => 'Ana Sayfa', 'url' => '/', 'active' => false],
                ['label' => 'Genel Tartışma', 'url' => route_path('categories.show', ['slug' => 'genel-tartisma'], 'tr'), 'active' => false],
                ['label' => 'Yeni Konu', 'url' => '#', 'active' => true],
            ],
        ]);
        $this->assertStringContainsString(route_path('categories.show', ['slug' => 'genel-tartisma'], 'tr'), $html2);
        $this->assertStringContainsString('Genel Tartışma', $html2);
    }

    public function testCreateThreadViewRendersSingleColumnThreadComposerAndElements(): void
    {
        $request = new Psr7Request('GET', route_path('threads.create'));
        $response = $this->controller->create($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('thread-composer', $body);
        $this->assertStringContainsString('thread-composer__card', $body);

        $this->assertStringContainsString('id="threadForm"', $body);
        $this->assertStringContainsString('id="inputTitle"', $body);
        $this->assertStringContainsString('id="selectCategory"', $body);
        $this->assertStringContainsString('id="selectPrefix"', $body);
        $this->assertStringContainsString('data-rich-editor', $body);
        $this->assertStringContainsString('id="inputContent"', $body);
        $this->assertStringContainsString('data-attachment-uploader', $body);
        $this->assertStringContainsString('data-dropzone', $body);
        $this->assertStringNotContainsString('attachment-uploader__guest-notice', $body);

        $this->assertStringContainsString('thread-composer__btn--cancel', $body);
        $this->assertStringContainsString('id="btnTogglePreview"', $body);
        $this->assertStringContainsString('aria-controls="threadPreviewPanel"', $body);
        $this->assertStringContainsString('aria-expanded="false"', $body);
        $this->assertStringContainsString('thread-composer__btn--submit', $body);

        $this->assertStringContainsString('id="threadPreviewPanel"', $body);
        $this->assertStringContainsString('thread-composer__preview hidden', $body);
        $this->assertStringContainsString('aria-hidden="true"', $body);

        $this->assertStringContainsString('breadcrumb-bar', $body);
        $this->assertStringNotContainsString(route_path('categories.show', ['slug' => 'genel-tartisma']), $body);
    }

    public function testCreateThreadViewWithCategoryQueryIncludesCategoryInBreadcrumb(): void
    {
        $request = new Psr7Request('GET', route_path('threads.create') . '?category_id=1');
        $response = $this->controller->create($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('Genel Tartışma', $body);
        $this->assertStringContainsString(route_path('categories.show', ['slug' => 'genel-tartisma']), $body);
        $this->assertStringContainsString('selected', $body);
    }

    public function testEditThreadViewRendersEditBreadcrumbChain(): void
    {
        $request = new Psr7Request('GET', route_path('threads.edit', ['id' => 10]));
        $response = $this->controller->edit($request, 10);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('threadEditForm', $body);
        $this->assertStringContainsString('Var Olan Konu Başlığı', $body);
        $this->assertStringContainsString('Genel Tartışma', $body);

        $this->assertStringContainsString(route_path('categories.show', ['slug' => 'genel-tartisma']), $body);
        $this->assertStringContainsString('/threads/10', $body);

        $this->assertStringContainsString((string)__('threads.save_changes'), $body);
    }

    public function testValidationFailurePreservesOldCategoryAndPrefixSelection(): void
    {
        $request = new Psr7Request(
            'POST',
            route_path('threads.index'),
            ['Content-Type' => 'application/x-www-form-urlencoded'],
            'title=&content=&category_id=1&prefix_id=5'
        );

        $response = $this->controller->store($request);
        $this->assertSame(400, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('thread-composer__error-alert', $body);

        $this->assertMatchesRegularExpression('/value="1"\s+selected/', $body);
    }

    public function testRendersGuestUploadDisabledBannerWhenUnauthenticated(): void
    {
        $_SESSION = [];
        $request = new Psr7Request('GET', route_path('threads.create'));
        $response = $this->controller->create($request);

        $this->assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();

        $this->assertStringContainsString('data-attachment-uploader', $body);
        $this->assertStringContainsString('attachment-uploader__guest-notice', $body);
        $this->assertStringContainsString((string)__('plugins.attachment.guest_upload_disabled'), $body);
        $this->assertStringNotContainsString('data-dropzone', $body);
    }
}
