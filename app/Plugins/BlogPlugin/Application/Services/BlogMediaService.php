<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Entities\BlogMedia;
use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogMediaRepositoryInterface;
use App\Plugins\BlogPlugin\Infrastructure\Storage\BlogMediaStorage;

class BlogMediaService
{
    public function __construct(
        private readonly BlogMediaRepositoryInterface $mediaRepo,
        private readonly BlogMediaStorage $storage
    ) {
    }

    public function upload(
        array $file,
        int $authorId,
        string $tenantId = 'default',
        BlogMediaRole $role = BlogMediaRole::INLINE
    ): BlogMedia {
        $storedMedia = $this->storage->storeUpload($file, $authorId, $tenantId, $role);

        $existing = $this->mediaRepo->findByChecksum($storedMedia->getChecksum(), $tenantId);
        if ($existing !== null) {
            return $existing;
        }

        $id = $this->mediaRepo->save($storedMedia);
        $storedMedia->setId($id);

        return $storedMedia;
    }

    public function getById(int $id): ?BlogMedia
    {
        return $this->mediaRepo->findById($id);
    }

    public function getAbsolutePath(BlogMedia $media): string
    {
        return $this->storage->getAbsolutePath($media->getFilepath());
    }

    public function delete(int $id): bool
    {
        $media = $this->mediaRepo->findById($id);
        if ($media === null) {
            return false;
        }

        $this->storage->delete($media->getFilepath());
        return $this->mediaRepo->delete($id);
    }

    public function getAuthorMedia(int $authorId, string $tenantId = 'default'): array
    {
        return $this->mediaRepo->findByAuthor($authorId, $tenantId);
    }
}
