<?php

declare(strict_types=1);

namespace App\Application\Admin\PostRevisions;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\I18n\Translator;

final class PostRevisionService
{
    public function __construct(
        private readonly EntityStoreInterface $entities,
        private readonly Translator $translator
    ) {}

    public function getAllRevisions(int $limit = 100): array
    {
        return $this->entities->findBy(PostRevision::class, [], ['id' => 'DESC'], $limit);
    }

    public function getRevision(int $id): ?PostRevision
    {
        $revision = $this->entities->find(PostRevision::class, $id);
        return $revision instanceof PostRevision ? $revision : null;
    }

    public function getPost(int $postId): ?Post
    {
        $post = $this->entities->find(Post::class, $postId);
        return $post instanceof Post ? $post : null;
    }

    public function revert(int $revisionId, int $userId): ?Post
    {
        return $this->entities->transactional(function () use ($revisionId, $userId): ?Post {
            $revision = $this->entities->find(PostRevision::class, $revisionId);
            if (!$revision instanceof PostRevision) {
                return null;
            }

            $post = $this->entities->find(Post::class, $revision->post_id);
            if (!$post instanceof Post) {
                return null;
            }

            $newRev = new PostRevision();
            $newRev->post_id = $post->id ?? 0;
            $newRev->user_id = $userId;
            $newRev->old_content = $post->content;
            $newRev->new_content = $revision->old_content;
            $newRev->edit_reason = $this->translator->trans('admin.modules.post_revisions.revert_reason', ['id' => (string)$revision->id]);
            $newRev->created_at = date('Y-m-d H:i:s');
            $this->entities->persist($newRev);

            $post->content = $revision->old_content;
            $post->updated_at = date('Y-m-d H:i:s');
            $this->entities->persist($post);
            $this->entities->flush();

            return $post;
        });
    }
}
