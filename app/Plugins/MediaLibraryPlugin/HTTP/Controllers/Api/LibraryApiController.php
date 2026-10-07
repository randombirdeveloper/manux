<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\LibraryService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use Throwable;

class LibraryApiController
{
    public function __construct(
        private LibraryService $libraryService,
        private MediaEntryRepositoryInterface $entryRepo,
        private MediaPolicyService $policyService
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $userId = (int)$user['id'];
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $filters = $request->getQueryParams();

        $entries = $this->libraryService->getUserLibrary($userId, $tenantId, $filters);
        $total = $this->libraryService->countUserLibrary($userId, $tenantId, $filters);

        return $this->json([
            'entries' => array_map(fn ($e) => $this->formatEntry($e), $entries),
            'total' => $total,
            'page' => max(1, (int)($filters['page'] ?? 1)),
        ]);
    }

    public function userLibrary(Psr7Request $request): Psr7Response
    {
        $targetUserId = (int)($request->getAttribute('userId') ?? ($request->getQueryParams()['userId'] ?? 0));
        if ($targetUserId <= 0) {
            return $this->json(['error' => __('media.errors.not_found')], 404);
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $filters = $request->getQueryParams();
        if ($viewerId !== $targetUserId) {
            $filters['is_private'] = 0;
        }

        $entries = $this->libraryService->getUserLibrary($targetUserId, $tenantId, $filters);
        $visibleEntries = [];
        foreach ($entries as $entry) {
            if ($this->policyService->canViewEntry($viewerId, $viewerRoleId, $entry)) {
                $visibleEntries[] = $this->formatEntry($entry);
            }
        }

        $stats = $this->libraryService->getUserStatistics($targetUserId, $tenantId);

        return $this->json([
            'entries' => $visibleEntries,
            'total' => count($visibleEntries),
            'stats' => $stats,
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $body = $request->getParsedBody();
        $mediaItemId = (int)($body['media_item_id'] ?? 0);
        $statusStr = (string)($body['status'] ?? 'plan_to_watch');
        $status = MediaLibraryStatus::tryFrom($statusStr) ?? MediaLibraryStatus::PLAN_TO_WATCH;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        if ($mediaItemId <= 0) {
            return $this->json(['error' => __('media.errors.item_not_found')], 400);
        }

        try {
            $entry = $this->libraryService->addToLibrary((int)$user['id'], $mediaItemId, $status, $tenantId);
            return $this->json([
                'success' => true,
                'entry' => $this->formatEntry($entry),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $body = (array)($request->getParsedBody() ?? []);
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? ($body['id'] ?? ($body['entry_id'] ?? 0))));
        $entry = $this->entryRepo->findById($id);
        if ($entry === null) {
            return $this->json(['error' => __('media.errors.entry_not_found')], 404);
        }

        if (!$this->policyService->canManageEntry((int)$user['id'], (int)$user['role_id'], $entry)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        try {
            $updated = $this->libraryService->updateProgress($entry->getUserId(), $id, $body);
            return $this->json([
                'success' => true,
                'entry' => $this->formatEntry($updated),
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $body = (array)($request->getParsedBody() ?? []);
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? ($body['id'] ?? ($body['entry_id'] ?? 0))));
        $entry = $this->entryRepo->findById($id);
        if ($entry === null) {
            return $this->json(['error' => __('media.errors.entry_not_found')], 404);
        }

        if (!$this->policyService->canManageEntry((int)$user['id'], (int)$user['role_id'], $entry)) {
            return $this->json(['error' => __('media.errors.unauthorized')], 403);
        }

        try {
            $this->libraryService->removeFromLibrary($entry->getUserId(), $id);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $stats = $this->libraryService->getUserStatistics((int)$user['id'], $tenantId);

        return $this->json($stats);
    }

    private function formatEntry(MediaEntry $entry): array
    {
        $mediaItem = $entry->getMediaItem();
        return [
            'id' => $entry->getId(),
            'user_id' => $entry->getUserId(),
            'media_item_id' => $entry->getMediaItemId(),
            'status' => $entry->getStatus()->value,
            'status_label' => $entry->getStatus()->label(),
            'score' => $entry->getScore(),
            'progress_episodes' => $entry->getProgressEpisodes(),
            'progress_chapters' => $entry->getProgressChapters(),
            'progress_volumes' => $entry->getProgressVolumes(),
            'start_date' => $entry->getStartDate(),
            'finish_date' => $entry->getFinishDate(),
            'notes' => $entry->getNotes(),
            'is_private' => $entry->isPrivate(),
            'rewatch_count' => $entry->getRewatchCount(),
            'updated_at' => $entry->getUpdatedAt(),
            'media_item' => $mediaItem !== null ? [
                'id' => $mediaItem->getId(),
                'title' => $mediaItem->getTitleRomaji(),
                'title_english' => $mediaItem->getTitleEnglish(),
                'type' => $mediaItem->getType()->value,
                'format' => $mediaItem->getFormat()->value,
                'status' => $mediaItem->getStatus()->value,
                'cover_image' => $mediaItem->getCoverImage(),
                'episodes' => $mediaItem->getEpisodes(),
                'chapters' => $mediaItem->getChapters(),
                'volumes' => $mediaItem->getVolumes(),
            ] : null,
        ];
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
