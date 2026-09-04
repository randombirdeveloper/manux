<?php

declare(strict_types=1);

namespace App\Application\Admin\PostRevisions;

use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class PostRevisionService
{
    public function __construct(
        private readonly PostRevisionRepositoryInterface $revisions,
        private readonly PostRepositoryInterface $posts,
        private readonly Translator $translator,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function getAllRevisions(int $limit = 100): array
    {
        return $this->revisions->findAll($limit);
    }

    public function getRevision(int $id): ?PostRevision
    {
        return $this->revisions->find($id);
    }

    public function getPost(int $postId): ?Post
    {
        $post = $this->posts->find($postId);
        return $post instanceof Post ? $post : null;
    }

    public function revert(int $revisionId, int $userId): ?Post
    {
        $callback = function () use ($revisionId, $userId): ?Post {
            $revision = $this->revisions->find($revisionId);
            if (!$revision instanceof PostRevision) {
                return null;
            }

            $post = $this->posts->find($revision->post_id);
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
            $this->revisions->save($newRev);

            $post->content = $revision->old_content;
            $post->updated_at = date('Y-m-d H:i:s');
            $this->posts->save($post);

            return $post;
        };

        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }
}
