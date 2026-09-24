<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\Ports\MediaCatalogPort;

final class MediaCatalogPortService implements MediaCatalogPort
{
    public function __construct(
        private readonly MediaItemRepositoryInterface $mediaItemRepository
    ) {
    }

    public function findById(int $mediaId): ?array
    {
        $item = $this->mediaItemRepository->findById($mediaId);
        if ($item === null) {
            return null;
        }

        return [
            'id' => $item->getId(),
            'title' => $item->getTitleRomaji(),
            'title_en' => $item->getTitleEnglish(),
            'title_native' => $item->getTitleNative(),
            'media_type' => $item->getType()->value,
            'format' => $item->getFormat()->value,
            'status' => $item->getStatus()->value,
            'total_episodes' => $item->getEpisodes(),
            'total_chapters' => $item->getChapters(),
            'total_volumes' => $item->getVolumes(),
            'cover_image' => $item->getCoverImage(),
            'banner_image' => $item->getBannerImage(),
            'synopsis' => $item->getSynopsis(),
            'average_score' => $item->getAverageScore(),
            'year' => $item->getSeasonYear(),
            'season' => $item->getSeason()?->value,
        ];
    }

    public function search(string $query, ?string $type = null, int $limit = 20): array
    {
        $filters = ['search' => $query];
        if ($type !== null) {
            $filters['type'] = $type;
        }

        $items = $this->mediaItemRepository->paginate('default', 1, $limit, $filters);
        $result = [];
        foreach ($items as $item) {
            $result[] = [
                'id' => $item->getId(),
                'title' => $item->getTitleRomaji(),
                'media_type' => $item->getType()->value,
                'format' => $item->getFormat()->value,
                'status' => $item->getStatus()->value,
                'cover_image' => $item->getCoverImage(),
                'total_episodes' => $item->getEpisodes(),
            ];
        }

        return $result;
    }

    public function getSeriesSummary(int $mediaId): ?array
    {
        return $this->findById($mediaId);
    }
}
