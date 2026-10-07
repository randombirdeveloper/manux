<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaCatalogSyncService;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use Throwable;

class MediaCatalogApiController
{
    public function __construct(
        private MediaCatalogSyncService $syncService,
        private MediaItemRepositoryInterface $itemRepo
    ) {
    }

    public function search(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $query = trim((string)($params['q'] ?? ''));
        if ($query === '') {
            return $this->json(['items' => [], 'total' => 0, 'page' => 1, 'has_more' => false]);
        }

        $typeStr = (string)($params['type'] ?? 'anime');
        $type = MediaType::tryFrom($typeStr) ?? MediaType::ANIME;

        $providerEnum = null;
        if (!empty($params['provider'])) {
            $providerEnum = MediaSourceProvider::tryFrom((string)$params['provider']);
        }

        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = min(50, max(1, (int)($params['per_page'] ?? 25)));

        $result = $this->syncService->search($query, $type, $providerEnum, $page, $perPage);

        return $this->json($result);
    }

    public function import(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $body = $request->getParsedBody();
        $providerStr = (string)($body['provider'] ?? '');
        $providerItemId = trim((string)($body['provider_item_id'] ?? ''));
        $typeStr = (string)($body['type'] ?? 'anime');

        $provider = MediaSourceProvider::tryFrom($providerStr);
        $type = MediaType::tryFrom($typeStr) ?? MediaType::ANIME;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        if ($provider === null || $providerItemId === '') {
            return $this->json(['error' => __('media.validation.title_required')], 400);
        }

        try {
            $item = $this->syncService->importFromProvider($provider, $providerItemId, $type, $tenantId);
            return $this->json([
                'success' => true,
                'item' => [
                    'id' => $item->getId(),
                    'title' => $item->getTitleRomaji(),
                    'title_english' => $item->getTitleEnglish(),
                    'type' => $item->getType()->value,
                    'format' => $item->getFormat()->value,
                    'status' => $item->getStatus()->value,
                    'cover_image' => $item->getCoverImage(),
                    'episodes' => $item->getEpisodes(),
                    'chapters' => $item->getChapters(),
                ],
            ]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage()], 400);
        }
    }

    public function details(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        if ($id <= 0) {
            return $this->json(['error' => __('media.errors.not_found')], 404);
        }

        $item = $this->itemRepo->findById($id);
        if ($item === null) {
            return $this->json(['error' => __('media.errors.item_not_found')], 404);
        }

        return $this->json([
            'id' => $item->getId(),
            'tenant_id' => $item->getTenantId(),
            'type' => $item->getType()->value,
            'format' => $item->getFormat()->value,
            'status' => $item->getStatus()->value,
            'season' => $item->getSeason()?->value,
            'season_year' => $item->getSeasonYear(),
            'title_romaji' => $item->getTitleRomaji(),
            'title_english' => $item->getTitleEnglish(),
            'title_native' => $item->getTitleNative(),
            'synopsis' => $item->getSynopsis(),
            'cover_image' => $item->getCoverImage(),
            'banner_image' => $item->getBannerImage(),
            'episodes' => $item->getEpisodes(),
            'chapters' => $item->getChapters(),
            'volumes' => $item->getVolumes(),
            'duration' => $item->getDuration(),
            'average_score' => $item->getAverageScore(),
            'popularity' => $item->getPopularity(),
            'is_adult' => $item->isAdult(),
            'mal_id' => $item->getMalId(),
            'kitsu_id' => $item->getKitsuId(),
            'mangadex_id' => $item->getMangadexId(),
            'mangaupdates_id' => $item->getMangaupdatesId(),
        ]);
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
