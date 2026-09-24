<?php

declare(strict_types=1);

namespace App\Plugins\LoreArchivePlugin\Services;

use App\Plugins\LoreArchivePlugin\Repositories\LoreEntryRepositoryInterface;
use App\Security\XssFilter;

final class LoreArchiveService
{
    public function __construct(
        private readonly LoreEntryRepositoryInterface $repository
    ) {
    }

    public function createProposal(array $data): int
    {
        $entryId = $this->repository->createEntry([
            'tenant_id' => $data['tenant_id'] ?? 'default',
            'user_id' => (int)($data['user_id'] ?? 1),
            'media_id' => isset($data['media_id']) ? (int)$data['media_id'] : null,
            'type' => $data['type'] ?? 'lore',
            'title' => (string)($data['title'] ?? ''),
            'content' => (string)($data['content'] ?? ''),
            'status' => 'proposal',
        ]);

        $revisionId = $this->repository->createRevision([
            'tenant_id' => $data['tenant_id'] ?? 'default',
            'entry_id' => $entryId,
            'user_id' => (int)($data['user_id'] ?? 1),
            'title' => (string)($data['title'] ?? ''),
            'content' => (string)($data['content'] ?? ''),
            'change_summary' => (string)($data['change_summary'] ?? __('plugins.lore.initial_proposal')),
            'status' => 'pending',
        ]);

        $this->repository->updateEntry($entryId, [
            'current_revision_id' => $revisionId,
        ], $data['tenant_id'] ?? 'default');

        return $entryId;
    }

    public function proposeRevision(
        int $entryId,
        int $userId,
        string $title,
        string $content,
        ?string $changeSummary = null,
        string $tenantId = 'default'
    ): int {
        return $this->repository->createRevision([
            'tenant_id' => $tenantId,
            'entry_id' => $entryId,
            'user_id' => $userId,
            'title' => $title,
            'content' => $content,
            'change_summary' => $changeSummary ?? (string)__('plugins.lore.proposed_edit'),
            'status' => 'pending',
        ]);
    }

    public function approveRevision(
        int $entryId,
        int $revisionId,
        int $moderatorUserId,
        string $newStatus = 'supported',
        string $tenantId = 'default'
    ): bool {
        $revision = $this->repository->findRevisionById($revisionId, $tenantId);
        if ($revision === null || (int)$revision['entry_id'] !== $entryId) {
            return false;
        }

        $revUpdated = $this->repository->updateRevisionStatus($revisionId, 'approved', $moderatorUserId, $tenantId);
        if (!$revUpdated) {
            return false;
        }

        return $this->repository->updateEntry($entryId, [
            'title' => $revision['title'],
            'content' => $revision['content'],
            'status' => $newStatus,
            'current_revision_id' => $revisionId,
        ], $tenantId);
    }

    public function rollbackToRevision(
        int $entryId,
        int $targetRevisionId,
        int $moderatorUserId,
        string $tenantId = 'default'
    ): bool {
        $revision = $this->repository->findRevisionById($targetRevisionId, $tenantId);
        if ($revision === null || (int)$revision['entry_id'] !== $entryId) {
            return false;
        }

        $rollbackRevisionId = $this->repository->createRevision([
            'tenant_id' => $tenantId,
            'entry_id' => $entryId,
            'user_id' => $moderatorUserId,
            'title' => $revision['title'],
            'content' => $revision['content'],
            'change_summary' => (string)__('plugins.lore.rollback_summary', ['rev' => (string)$targetRevisionId]),
            'status' => 'approved',
            'moderator_user_id' => $moderatorUserId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->repository->updateEntry($entryId, [
            'title' => $revision['title'],
            'content' => $revision['content'],
            'current_revision_id' => $rollbackRevisionId,
        ], $tenantId);
    }

    public function getEntry(int $id, string $tenantId = 'default'): ?array
    {
        return $this->repository->findEntryById($id, $tenantId);
    }

    public function getRevisionHistory(int $entryId, string $tenantId = 'default'): array
    {
        return $this->repository->getRevisions($entryId, $tenantId);
    }

    public function renderEntryCard(int $id, ?int $viewerUserId = null, string $tenantId = 'default'): string
    {
        $entry = $this->repository->findEntryById($id, $tenantId);
        if ($entry === null) {
            return '<div class="lore-placeholder text-center text-muted p-4"><i class="fa-solid fa-scroll mr-2"></i>' . XssFilter::escape((string)__('plugins.lore.unavailable')) . '</div>';
        }

        $title = XssFilter::escape((string)$entry['title']);
        $content = XssFilter::escape((string)$entry['content']);
        $statusKey = (string)$entry['status'];
        $type = XssFilter::escape((string)$entry['type']);

        $statusLabel = match ($statusKey) {
            'confirmed' => (string)__('plugins.lore.status_confirmed'),
            'supported' => (string)__('plugins.lore.status_supported'),
            'debunked' => (string)__('plugins.lore.status_debunked'),
            default => (string)__('plugins.lore.status_proposal'),
        };
        $statusClass = match ($statusKey) {
            'confirmed' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30',
            'supported' => 'bg-blue-500/20 text-blue-400 border-blue-500/30',
            'debunked' => 'bg-rose-500/20 text-rose-400 border-rose-500/30',
            default => 'bg-amber-500/20 text-amber-400 border-amber-500/30',
        };

        $icon = $type === 'theory' ? 'fa-lightbulb' : 'fa-scroll';

        return '<div class="lore-entry-card card p-4 my-4 border border-white/10 bg-dark-card rounded-2xl shadow-lg" data-lore-id="' . $id . '">'
            . '<div class="lore-entry-card__header flex items-center justify-between gap-3 mb-3">'
            . '<div class="flex items-center gap-2"><i class="fa-solid ' . $icon . ' text-primary"></i><span class="font-bold text-white text-base">' . $title . '</span></div>'
            . '<span class="px-2.5 py-1 rounded-xl text-xs font-bold border ' . $statusClass . '">' . XssFilter::escape($statusLabel) . '</span>'
            . '</div>'
            . '<div class="lore-entry-card__body text-xs text-dark-muted leading-relaxed mb-3">' . $content . '</div>'
            . '<div class="lore-entry-card__footer flex items-center justify-between text-[11px] text-muted border-t border-white/5 pt-2">'
            . '<span><i class="fa-solid fa-clock-rotate-left mr-1"></i>' . XssFilter::escape((string)__('plugins.lore.rev_prefix', ['id' => (string)($entry['current_revision_id'] ?? 1)])) . '</span>'
            . '<span class="uppercase tracking-wider font-semibold">' . $type . '</span>'
            . '</div>'
            . '</div>';
    }
}
