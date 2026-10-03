<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\Commands\UpdateWikiPostCommand;
use App\Cqrs\Commands\UpdateWikiPostHandler;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Exceptions\ForbiddenException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Infrastructure\Persistence\DatabasePostRevisionRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use PHPUnit\Framework\TestCase;

final class WikiPostEditingTest extends TestCase
{
    private EntityManager $em;
    private EntityManagerPostRepository $postRepo;
    private DatabasePostRevisionRepository $revisionRepo;
    private UpdateWikiPostHandler $handler;
    private User $author;
    private User $editor;
    private Post $wikiPost;
    private Post $lockedWikiPost;
    private Post $normalPost;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $this->postRepo = new EntityManagerPostRepository($this->em);
        $this->revisionRepo = new DatabasePostRevisionRepository($this->em);
        $this->handler = new UpdateWikiPostHandler($this->postRepo, $this->revisionRepo);

        $this->author = new User(['username' => 'wiki_author', 'email' => 'wauthor@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->author);

        $this->editor = new User(['username' => 'wiki_editor', 'email' => 'weditor@example.com', 'password_hash' => 'hash']);
        $this->em->save($this->editor);

        $cat = new Category(['name' => 'Knowledge Base', 'slug' => 'kb']);
        $this->em->save($cat);

        $thread = new Thread(['category_id' => (int)$cat->id, 'user_id' => (int)$this->author->id, 'title' => 'Wiki Guide', 'slug' => 'wiki-guide']);
        (new EntityManagerThreadRepository($this->em))->save($thread);

        $this->wikiPost = new Post([
            'thread_id' => (int)$thread->id,
            'user_id' => (int)$this->author->id,
            'content' => 'Original wiki content that can be edited by anyone.',
            'is_wiki' => true,
            'wiki_locked' => false,
            'version' => 1,
        ]);
        $this->postRepo->save($this->wikiPost);

        $this->lockedWikiPost = new Post([
            'thread_id' => (int)$thread->id,
            'user_id' => (int)$this->author->id,
            'content' => 'Locked wiki content that only author can edit.',
            'is_wiki' => true,
            'wiki_locked' => true,
            'version' => 1,
        ]);
        $this->postRepo->save($this->lockedWikiPost);

        $this->normalPost = new Post([
            'thread_id' => (int)$thread->id,
            'user_id' => (int)$this->author->id,
            'content' => 'Normal user post that non-authors cannot edit.',
            'is_wiki' => false,
            'version' => 1,
        ]);
        $this->postRepo->save($this->normalPost);
    }

    public function testNonAuthorCanEditUnlockedWikiPostAndCreatesRevision(): void
    {
        $command = new UpdateWikiPostCommand(
            (int)$this->wikiPost->id,
            (int)$this->editor->id,
            'Updated community wiki content by collaborator.',
            'Fixed typos and added references',
            1
        );

        $updated = $this->handler->handle($command);

        $this->assertSame('Updated community wiki content by collaborator.', $updated->content);
        $this->assertSame((int)$this->editor->id, $updated->last_edited_by);

        $revisions = $this->revisionRepo->findByPost((int)$this->wikiPost->id);
        $this->assertCount(1, $revisions);
        $this->assertSame('Original wiki content that can be edited by anyone.', $revisions[0]->old_content);
        $this->assertSame('Updated community wiki content by collaborator.', $revisions[0]->new_content);
        $this->assertSame('Fixed typos and added references', $revisions[0]->edit_reason);
    }

    public function testNonAuthorCannotEditLockedWikiPost(): void
    {
        $command = new UpdateWikiPostCommand(
            (int)$this->lockedWikiPost->id,
            (int)$this->editor->id,
            'Attempted edit on locked wiki'
        );

        $this->expectException(ForbiddenException::class);
        $this->handler->handle($command);
    }

    public function testNonAuthorCannotEditNormalPost(): void
    {
        $command = new UpdateWikiPostCommand(
            (int)$this->normalPost->id,
            (int)$this->editor->id,
            'Attempted edit on normal post'
        );

        $this->expectException(ForbiddenException::class);
        $this->handler->handle($command);
    }

    public function testOptimisticLockingConflictThrowsValidationException(): void
    {
        $command = new UpdateWikiPostCommand(
            (int)$this->wikiPost->id,
            (int)$this->editor->id,
            'Conflicting edit',
            'Edit reason',
            99
        );

        $this->expectException(ValidationException::class);
        $this->handler->handle($command);
    }
}
