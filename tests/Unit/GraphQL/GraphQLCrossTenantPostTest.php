<?php

declare(strict_types=1);

namespace Tests\Unit\GraphQL;

use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Exceptions\ValidationException;
use Manux\Extension\GraphQLApi\GraphQLMutationResolver;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

final class GraphQLCrossTenantPostTest extends TestCase
{
    public function testCreatePostThrowsValidationExceptionWhenThreadDoesNotExist(): void
    {
        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->with(9999)->willReturn(null);

        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $translator = new Translator();

        $resolver = new GraphQLMutationResolver($threadRepo, $postRepo, $translator);

        $this->expectException(ValidationException::class);
        $resolver->createPost(['threadId' => 9999, 'content' => 'Test reply'], 2, 1);
    }

    public function testCreatePostThrowsValidationExceptionWhenThreadBelongsToDifferentTenant(): void
    {
        $thread = new Thread();
        $thread->id = 50;
        $thread->tenant_id = 2;
        $thread->deleted_at = null;

        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->with(50)->willReturn($thread);

        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $translator = new Translator();

        $resolver = new GraphQLMutationResolver($threadRepo, $postRepo, $translator);

        $this->expectException(ValidationException::class);
        $resolver->createPost(['threadId' => 50, 'content' => 'Test cross tenant'], 2, 1);
    }

    public function testCreatePostSucceedsWhenThreadExistsAndTenantMatches(): void
    {
        $thread = new Thread();
        $thread->id = 100;
        $thread->tenant_id = 1;
        $thread->deleted_at = null;

        $threadRepo = $this->createMock(ThreadRepositoryInterface::class);
        $threadRepo->method('find')->with(100)->willReturn($thread);

        $postRepo = $this->createMock(PostRepositoryInterface::class);
        $postRepo->expects($this->once())->method('save');

        $translator = new Translator();

        $resolver = new GraphQLMutationResolver($threadRepo, $postRepo, $translator);

        $result = $resolver->createPost(['threadId' => 100, 'content' => 'Valid reply'], 2, 1);

        $this->assertSame('100', $result['thread_id']);
        $this->assertSame('Valid reply', $result['content']);
    }
}
