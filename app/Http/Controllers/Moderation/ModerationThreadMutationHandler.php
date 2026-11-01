<?php

declare(strict_types=1);

namespace App\Http\Controllers\Moderation;

use App\Application\Moderation\ModerationPermissionService;
use App\Domain\Entities\Post;
use App\Domain\Entities\PostRevision;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRevisionRepositoryInterface;
use App\Domain\Repositories\ThreadAdultContentRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\I18n\Translator;
use App\Security\AuditLoggerInterface;

final class ModerationThreadMutationHandler
{
    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly ModerationPermissionService $permissions,
        private readonly Translator $translator,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?PostRevisionRepositoryInterface $revisions = null,
        private readonly ?ThreadAdultContentRepositoryInterface $adultRepo = null,
        private readonly ?AuditLoggerInterface $audit = null
    ) {
    }

    public function update(Thread $thread, int $userId, array $body): ?string
    {
        $threadId = (int)$thread->id;
        $title = trim((string)($body['title'] ?? ''));
        $content = trim((string)($body['content'] ?? ''));
        $prefixId = isset($body['prefix_id']) && (int)$body['prefix_id'] > 0 ? (int)$body['prefix_id'] : null;
        $isAdult = !empty($body['is_adult']);

        if ($prefixId !== null && !$this->permissions->isPrefixValidForCategory($prefixId, (int)$thread->category_id)) {
            return $this->translator->trans('moderation.invalid_prefix_for_category');
        }

        $oldTitle = $thread->title;
        $oldContent = $thread->content;

        if ($title !== '') {
            $thread->title = $title;
        }

        $thread->prefix_id = $prefixId;
        $thread->updated_at = date('Y-m-d H:i:s');

        if ($content !== '' && $content !== $oldContent) {
            $thread->content = $content;
            $thread->content_format = 'markdown_v1';

            $firstPosts = $this->posts?->findBy(['thread_id' => $threadId], ['id' => 'ASC'], 1) ?? [];
            $firstPost = $firstPosts[0] ?? null;
            if ($firstPost instanceof Post) {
                $firstPost->content = $content;
                $firstPost->content_format = 'markdown_v1';
                $firstPost->updated_at = date('Y-m-d H:i:s');
                $this->posts?->save($firstPost);

                $revision = new PostRevision();
                $revision->post_id = (int)$firstPost->id;
                $revision->user_id = $userId;
                $revision->old_content = $oldContent;
                $revision->new_content = $content;
                $revision->content_format = 'markdown_v1';
                $revision->edit_reason = trim((string)($body['edit_reason'] ?? $this->translator->trans('moderation.moderator_edit')));
                $this->revisions?->save($revision);
            }
        }

        $this->threads->save($thread);

        $this->adultRepo?->setAdult($threadId, $isAdult, $userId);

        $this->audit?->log('moderation.thread_edited', $userId, [
            'thread_id' => $threadId,
            'old_title' => $oldTitle,
            'new_title' => $thread->title,
            'prefix_id' => $prefixId,
            'is_adult' => $isAdult,
        ]);

        return null;
    }

    public function move(Thread $thread, int $userId, int $targetCategoryId, ?int $prefixId): ?string
    {
        $threadId = (int)$thread->id;

        if (!$this->permissions->canMoveThread($userId, (int)$thread->category_id, $targetCategoryId)) {
            return $this->translator->trans('moderation.access_denied');
        }

        if ($prefixId !== null && !$this->permissions->isPrefixValidForCategory($prefixId, $targetCategoryId)) {
            return $this->translator->trans('moderation.invalid_prefix_for_category');
        }

        $oldCategoryId = (int)$thread->category_id;
        $thread->category_id = $targetCategoryId;
        $thread->prefix_id = $prefixId;
        $thread->updated_at = date('Y-m-d H:i:s');

        $this->threads->save($thread);

        $this->audit?->log('moderation.thread_moved', $userId, [
            'thread_id' => $threadId,
            'source_category_id' => $oldCategoryId,
            'target_category_id' => $targetCategoryId,
            'prefix_id' => $prefixId,
        ]);

        return null;
    }

    public function batch(int $userId, string $action, array $threadIds): ?string
    {
        $permAction = match ($action) {
            'delete', 'restore' => 'delete_thread',
            'move' => 'move_thread',
            default => 'edit_thread',
        };

        if (!$this->permissions->validateBulkAction($userId, 'thread', $threadIds, $permAction)) {
            return $this->translator->trans('moderation.unauthorized_target');
        }

        $now = date('Y-m-d H:i:s');
        $targetThreads = !empty($threadIds) ? $this->threads->findBy(['id' => $threadIds]) : [];
        if ($action === 'delete') {
            foreach ($targetThreads as $t) {
                if ($t instanceof Thread) {
                    $t->deleted_at = $now;
                    $this->threads->save($t);
                }
            }
            $this->audit?->log('moderation.bulk_threads_deleted', $userId, ['thread_ids' => $threadIds]);
        } elseif ($action === 'restore') {
            foreach ($targetThreads as $t) {
                if ($t instanceof Thread) {
                    $t->deleted_at = null;
                    $this->threads->save($t);
                }
            }
            $this->audit?->log('moderation.bulk_threads_restored', $userId, ['thread_ids' => $threadIds]);
        }

        return null;
    }
}
