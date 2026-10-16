<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\CategorySeoMetadata;
use App\Domain\Entities\SiteSeoSetting;
use App\Domain\Entities\ThreadSeoMetadata;
use App\Domain\Repositories\SeoMetadataRepositoryInterface as LegacySeoMetadataRepositoryInterface;
use App\Modules\Experience\Domain\Repository\SeoMetadataRepositoryInterface;

class DatabaseSeoMetadataRepository implements SeoMetadataRepositoryInterface, LegacySeoMetadataRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function findByThread(int $threadId): ?object
    {
        $record = $this->entityStore->findOneBy(ThreadSeoMetadata::class, ['thread_id' => $threadId]);
        return $record !== null ? (object)(array)$record : null;
    }

    public function save(object $metadata): void
    {
        $data = (array)$metadata;
        $threadId = (int)($data['thread_id'] ?? 0);
        $record = $this->entityStore->findOneBy(ThreadSeoMetadata::class, ['thread_id' => $threadId]);

        if (!($record instanceof ThreadSeoMetadata)) {
            $record = new ThreadSeoMetadata();
            $record->thread_id = $threadId;
            $record->created_at = date('Y-m-d H:i:s');
        }

        $record->meta_title = $data['meta_title'] ?? null;
        $record->meta_description = $data['meta_description'] ?? null;
        $record->meta_keywords = $data['meta_keywords'] ?? null;
        $record->canonical_url = $data['canonical_url'] ?? null;
        $record->og_image = $data['og_image'] ?? null;
        $record->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($record);
        if ($metadata instanceof ThreadSeoMetadata || $metadata instanceof \stdClass) {
            $metadata->id = $record->id;
        }
    }

    public function delete(object $metadata): void
    {
        $data = (array)$metadata;
        if (!empty($data['thread_id'])) {
            $this->entityStore->deleteWhere(ThreadSeoMetadata::class, ['thread_id' => (int)$data['thread_id']]);
        }
    }

    public function findSiteSeo(string $page = 'global'): ?array
    {
        try {
            $record = $this->entityStore->findOneBy(SiteSeoSetting::class, ['page_identifier' => $page]);
            if (!($record instanceof SiteSeoSetting)) {
                return null;
            }

            return [
                'id' => (int)($record->id ?? 0),
                'page_identifier' => $record->page_identifier,
                'meta_title' => (string)($record->meta_title ?? ''),
                'meta_description' => (string)($record->meta_description ?? ''),
                'meta_keywords' => (string)($record->meta_keywords ?? ''),
                'og_title' => (string)($record->og_title ?? ''),
                'og_description' => (string)($record->og_description ?? ''),
                'og_image' => (string)($record->og_image ?? ''),
                'og_type' => $record->og_type,
                'twitter_card' => $record->twitter_card,
                'canonical_url' => (string)($record->canonical_url ?? ''),
                'robots' => $record->robots,
                'structured_data' => (string)($record->structured_data ?? ''),
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function saveSiteSeo(string $page, array $data): void
    {
        $record = $this->entityStore->findOneBy(SiteSeoSetting::class, ['page_identifier' => $page]);
        if (!($record instanceof SiteSeoSetting)) {
            $record = new SiteSeoSetting();
            $record->page_identifier = $page;
            $record->created_at = date('Y-m-d H:i:s');
        }

        $record->meta_title = trim((string)($data['meta_title'] ?? ''));
        $record->meta_description = trim((string)($data['meta_description'] ?? ''));
        $record->meta_keywords = trim((string)($data['meta_keywords'] ?? ''));
        $record->og_title = trim((string)($data['og_title'] ?? ''));
        $record->og_description = trim((string)($data['og_description'] ?? ''));
        $record->og_image = trim((string)($data['og_image'] ?? ''));
        $record->og_type = trim((string)($data['og_type'] ?? 'website'));
        $record->twitter_card = trim((string)($data['twitter_card'] ?? 'summary_large_image'));
        $record->canonical_url = trim((string)($data['canonical_url'] ?? ''));
        $record->robots = trim((string)($data['robots'] ?? 'index, follow'));
        $record->structured_data = trim((string)($data['structured_data'] ?? ''));
        $record->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($record);
    }

    public function findCategorySeo(int $categoryId): ?array
    {
        try {
            $record = $this->entityStore->findOneBy(CategorySeoMetadata::class, ['category_id' => $categoryId]);
            if (!($record instanceof CategorySeoMetadata)) {
                return null;
            }

            return [
                'id' => (int)($record->id ?? 0),
                'category_id' => $record->category_id,
                'meta_title' => (string)($record->meta_title ?? ''),
                'meta_description' => (string)($record->meta_description ?? ''),
                'meta_keywords' => (string)($record->meta_keywords ?? ''),
                'canonical_url' => (string)($record->canonical_url ?? ''),
                'og_image' => (string)($record->og_image ?? ''),
                'robots_control' => (string)($record->robots_control ?? 'index, follow'),
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function saveCategorySeo(int $categoryId, array $data): void
    {
        $record = $this->entityStore->findOneBy(CategorySeoMetadata::class, ['category_id' => $categoryId]);
        if (!($record instanceof CategorySeoMetadata)) {
            $record = new CategorySeoMetadata();
            $record->category_id = $categoryId;
            $record->created_at = date('Y-m-d H:i:s');
        }

        $record->meta_title = trim((string)($data['seo_meta_title'] ?? $data['meta_title'] ?? ''));
        $record->meta_description = trim((string)($data['seo_meta_description'] ?? $data['meta_description'] ?? ''));
        $record->meta_keywords = trim((string)($data['seo_meta_keywords'] ?? $data['meta_keywords'] ?? ''));
        $record->canonical_url = trim((string)($data['seo_canonical_url'] ?? $data['canonical_url'] ?? ''));
        $record->og_image = trim((string)($data['seo_og_image'] ?? $data['og_image'] ?? ''));
        $record->robots_control = trim((string)($data['seo_robots_control'] ?? $data['robots_control'] ?? 'index, follow'));
        $record->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($record);
    }

    public function deleteCategorySeo(int $categoryId): void
    {
        $this->entityStore->deleteWhere(CategorySeoMetadata::class, ['category_id' => $categoryId]);
    }

    public function findThreadSeo(int $threadId): ?array
    {
        try {
            $record = $this->entityStore->findOneBy(ThreadSeoMetadata::class, ['thread_id' => $threadId]);
            if (!($record instanceof ThreadSeoMetadata)) {
                return null;
            }

            return [
                'id' => (int)($record->id ?? 0),
                'thread_id' => $record->thread_id,
                'meta_title' => (string)($record->meta_title ?? ''),
                'meta_description' => (string)($record->meta_description ?? ''),
                'meta_keywords' => (string)($record->meta_keywords ?? ''),
                'canonical_url' => (string)($record->canonical_url ?? ''),
                'og_image' => (string)($record->og_image ?? ''),
                'robots_control' => (string)($record->robots_control ?? 'index, follow'),
                'created_at' => $record->created_at,
                'updated_at' => $record->updated_at,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    public function saveThreadSeo(int $threadId, array $data): void
    {
        $record = $this->entityStore->findOneBy(ThreadSeoMetadata::class, ['thread_id' => $threadId]);
        if (!($record instanceof ThreadSeoMetadata)) {
            $record = new ThreadSeoMetadata();
            $record->thread_id = $threadId;
            $record->created_at = date('Y-m-d H:i:s');
        }

        $record->meta_title = trim((string)($data['seo_meta_title'] ?? $data['meta_title'] ?? ''));
        $record->meta_description = trim((string)($data['seo_meta_description'] ?? $data['meta_description'] ?? ''));
        $record->meta_keywords = trim((string)($data['seo_meta_keywords'] ?? $data['meta_keywords'] ?? ''));
        $record->canonical_url = trim((string)($data['seo_canonical_url'] ?? $data['canonical_url'] ?? ''));
        $record->og_image = trim((string)($data['seo_og_image'] ?? $data['og_image'] ?? ''));
        $record->updated_at = date('Y-m-d H:i:s');

        $this->entityStore->save($record);
    }

    public function deleteThreadSeo(int $threadId): void
    {
        $this->entityStore->deleteWhere(ThreadSeoMetadata::class, ['thread_id' => $threadId]);
    }
}
