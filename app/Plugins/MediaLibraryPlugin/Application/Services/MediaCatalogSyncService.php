<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Services;

use App\Plugins\MediaLibraryPlugin\Application\Contracts\MediaProviderInterface;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderEntryDTO;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use InvalidArgumentException;
use Throwable;

class MediaCatalogSyncService
{
    private array $providers = [];

    public function __construct(
        private MediaItemRepositoryInterface $itemRepo,
        array $providers = []
    ) {
        foreach ($providers as $provider) {
            if ($provider instanceof MediaProviderInterface) {
                $this->providers[$provider->getProvider()->value] = $provider;
            }
        }
    }

    public function registerProvider(MediaProviderInterface $provider): void
    {
        $this->providers[$provider->getProvider()->value] = $provider;
    }

    public function getProvider(MediaSourceProvider $provider): ?MediaProviderInterface
    {
        return $this->providers[$provider->value] ?? null;
    }

    public function search(
        string $query,
        MediaType $type,
        ?MediaSourceProvider $sourceProvider = null,
        int $page = 1,
        int $perPage = 25
    ): array {
        if ($sourceProvider !== null) {
            $provider = $this->getProvider($sourceProvider);
            if ($provider === null || !$provider->isAvailable()) {
                return ['items' => [], 'errors' => [__('media.errors.provider_failed')]];
            }

            try {
                $result = $provider->search($query, $type, $page, $perPage);
                return [
                    'items' => $result->items,
                    'total' => $result->totalCount,
                    'page' => $result->currentPage,
                    'has_more' => $result->hasMore,
                    'errors' => [],
                ];
            } catch (Throwable $e) {
                return ['items' => [], 'errors' => [$e->getMessage()]];
            }
        }

        $items = [];
        $errors = [];

        foreach ($this->providers as $provider) {
            if (!$provider->isAvailable() || !$provider->getProvider()->supportsType($type)) {
                continue;
            }

            try {
                $result = $provider->search($query, $type, $page, $perPage);
                foreach ($result->items as $item) {
                    $items[] = $item;
                }
            } catch (Throwable $e) {
                $errors[$provider->getProvider()->value] = $e->getMessage();
            }
        }

        return [
            'items' => $items,
            'errors' => $errors,
        ];
    }

    public function importFromProvider(
        MediaSourceProvider $providerEnum,
        string $providerItemId,
        MediaType $type,
        string $tenantId = 'default'
    ): MediaItem {
        $existing = $this->findExistingInCatalog($providerEnum, $providerItemId, $type);
        if ($existing !== null) {
            return $existing;
        }

        $provider = $this->getProvider($providerEnum);
        if ($provider === null || !$provider->isAvailable()) {
            throw new InvalidArgumentException(__('media.errors.provider_failed'));
        }

        $dto = $provider->getDetails($providerItemId, $type);
        if ($dto === null) {
            throw new InvalidArgumentException(__('media.errors.item_not_found'));
        }

        return $this->createItemFromDTO($dto, $tenantId);
    }

    public function createItemFromDTO(ProviderEntryDTO $dto, string $tenantId = 'default'): MediaItem
    {
        $existing = $this->findExistingInCatalog($dto->provider, $dto->providerItemId, $dto->type);
        if ($existing !== null) {
            return $existing;
        }

        $now = date('Y-m-d H:i:s');
        $item = new MediaItem(
            null,
            $tenantId,
            $dto->type,
            $dto->format,
            $dto->status,
            $dto->season,
            $dto->seasonYear,
            $dto->titleRomaji,
            $dto->titleEnglish,
            $dto->titleNative,
            $dto->synopsis,
            $dto->coverImage,
            $dto->bannerImage,
            $dto->episodes,
            $dto->chapters,
            $dto->volumes,
            $dto->duration,
            $dto->averageScore,
            $dto->popularity,
            $dto->isAdult,
            $dto->malId,
            $dto->kitsuId,
            $dto->mangadexId,
            $dto->mangaupdatesId,
            null,
            $dto->extraMeta,
            $now,
            $now
        );

        $id = $this->itemRepo->save($item);
        $item->setId($id);

        return $item;
    }

    private function findExistingInCatalog(MediaSourceProvider $provider, string $providerItemId, MediaType $type): ?MediaItem
    {
        return match ($provider) {
            MediaSourceProvider::JIKAN, MediaSourceProvider::MAL => is_numeric($providerItemId)
                ? $this->itemRepo->findByMalId((int)$providerItemId, $type->value)
                : null,
            MediaSourceProvider::KITSU => $this->itemRepo->findByKitsuId($providerItemId, $type->value),
            MediaSourceProvider::MANGADEX => $this->itemRepo->findByMangadexId($providerItemId),
            MediaSourceProvider::MANGAUPDATES => $this->itemRepo->findByMangaupdatesId($providerItemId),
        };
    }
}
