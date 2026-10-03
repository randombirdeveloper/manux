<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;

class UpdateWikiPostHandler implements CommandHandlerInterface
{
    private PostRepositoryInterface $posts;
    private PostRevisionRepositoryInterface $revisions;

    public function __construct(
        ?PostRepositoryInterface $posts = null,
        ?PostRevisionRepositoryInterface $revisions = null
    ) {
        $this->posts = $posts ?? app(PostRepositoryInterface::class);
        $this->revisions = $revisions ?? app(PostRevisionRepositoryInterface::class);
    }

    public function handle(object $command): Post
    {
        if (!$command instanceof UpdateWikiPostCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateWikiPostCommand::class);
        }

        $post = $this->posts->find($command->postId);
        if (!$post instanceof Post) {
            throw new NotFoundException(__('messages.not_found'));
        }

        if (!$post->is_wiki && (int)$post->user_id !== $command->userId) {
            throw new ForbiddenException(__('messages.forbidden'));
        }

        if ($post->is_wiki && $post->wiki_locked && (int)$post->user_id !== $command->userId) {
            throw new ForbiddenException(__('messages.forbidden'));
        }

        if ($command->expectedVersion !== null && (int)$post->version !== $command->expectedVersion) {
            throw new ValidationException(['version' => __('messages.conflict')]);
        }

        $oldContent = $post->content;
        $newContent = trim($command->content);

        if ($newContent === '') {
            throw new ValidationException(['content' => __('validation.required')]);
        }

        $revision = new PostRevision();
        $revision->post_id = (int)$post->id;
        $revision->user_id = $command->userId;
        $revision->old_content = $oldContent;
        $revision->new_content = $newContent;
        $revision->edit_reason = $command->editReason;
        $revision->created_at = date('Y-m-d H:i:s');
        $this->revisions->save($revision);

        $post->content = $newContent;
        $post->last_edited_by = $command->userId;
        $post->updated_at = date('Y-m-d H:i:s');
        $this->posts->save($post);

        return $post;
    }
}
