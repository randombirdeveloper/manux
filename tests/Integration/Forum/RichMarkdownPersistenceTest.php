<?php

declare(strict_types=1);

namespace Tests\Integration\Forum;

use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\UpdateThreadCommand;
use App\Cqrs\Commands\UpdateThreadHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Validation\Validator;
use App\View\Components\Forum\RichEditorComponent;
use PHPUnit\Framework\TestCase;

final class RichMarkdownPersistenceTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerThreadRepository $threadRepo;
    private EntityManagerPostRepository $postRepo;
    private EntityManagerCategoryRepository $categoryRepo;
    private EntityManagerUserRepository $userRepo;
    private Category $category;
    private User $user;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->threadRepo = new EntityManagerThreadRepository($this->em);
        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->categoryRepo = new EntityManagerCategoryRepository($this->em);
        $this->userRepo = new EntityManagerUserRepository($this->em);

        $this->category = new Category();
        $this->category->name = 'General Discussion';
        $this->category->slug = 'general-discussion';
        $this->categoryRepo->save($this->category);

        $this->user = new User();
        $this->user->username = 'authoruser';
        $this->user->email = 'author@example.com';
        $this->user->password_hash = 'hash';
        $this->user->role_id = 1;
        $this->userRepo->save($this->user);
    }

    public function testCreateThreadPersistsMarkdownFormatOnThreadAndFirstPost(): void
    {
        $handler = new CreateThreadHandler($this->threadRepo, new Validator(), null, $this->postRepo, null);

        $cmd = new CreateThreadCommand(
            (int)$this->category->id,
            (int)$this->user->id,
            'Brand New Topic',
            'Here is the **markdown** content for the thread.'
        );

        $thread = $handler->handle($cmd);

        $this->assertInstanceOf(Thread::class, $thread);
        $this->assertSame('markdown_v1', $thread->content_format);

        $posts = $this->postRepo->findByThread((int)$thread->id);
        $this->assertNotEmpty($posts);
        $firstPost = $posts[0];
        $this->assertSame('markdown_v1', $firstPost->content_format);
    }

    public function testUpdateThreadPersistsMarkdownFormatOnThreadAndFirstPost(): void
    {
        $createHandler = new CreateThreadHandler($this->threadRepo, new Validator(), null, $this->postRepo, null);
        $thread = $createHandler->handle(new CreateThreadCommand(
            (int)$this->category->id,
            (int)$this->user->id,
            'Old Title',
            'Initial content'
        ));

        $auth = $this->createMock(PrincipalAuthorizationInterface::class);
        $auth->method('allows')->willReturn(true);

        $updateHandler = new UpdateThreadHandler(
            $this->threadRepo,
            new Validator(),
            $auth,
            null,
            null,
            null,
            $this->postRepo
        );

        $updateCmd = new UpdateThreadCommand(
            (int)$thread->id,
            (int)$this->user->id,
            (int)$this->category->id,
            'Updated Title',
            'Updated **bold** content',
            null,
            false,
            false
        );

        $updatedThread = $updateHandler->handle($updateCmd);

        $this->assertSame('markdown_v1', $updatedThread->content_format);
        $posts = $this->postRepo->findByThread((int)$thread->id);
        $this->assertSame('markdown_v1', $posts[0]->content_format);
    }

    public function testCreatePostPersistsMarkdownFormat(): void
    {
        $createHandler = new CreateThreadHandler($this->threadRepo, new Validator(), null, $this->postRepo, null);
        $thread = $createHandler->handle(new CreateThreadCommand(
            (int)$this->category->id,
            (int)$this->user->id,
            'Main Topic',
            'First post content'
        ));

        $postHandler = new CreatePostHandler($this->postRepo, new Validator(), $this->threadRepo);
        $postCmd = new CreatePostCommand(
            (int)$thread->id,
            (int)$this->user->id,
            'A quick reply in **markdown**.'
        );

        $post = $postHandler->handle($postCmd);

        $this->assertSame('markdown_v1', $post->content_format);
        $this->assertSame('A quick reply in **markdown**.', $post->content);
    }

    public function testRichEditorComponentConvertsLegacyAutoHtmlAndOutputsFormatField(): void
    {
        $component = new RichEditorComponent();
        $legacyHtml = '<p>This is <strong>bold</strong> and <em>italic</em>.</p>';

        $rendered = $component->render([
            'name' => 'content',
            'value' => $legacyHtml,
            'content_format' => 'legacy_auto',
        ]);

        $this->assertStringContainsString("name='content_format' value='markdown_v1'", $rendered);
        $this->assertStringContainsString('This is **bold** and *italic*.', $rendered);
        $this->assertStringNotContainsString('<p>', $rendered);
    }
}
