<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\BookmarkCollection;
use App\Domain\Entities\BookmarkNote;

interface BookmarkCollectionRepositoryInterface
{
    public function listCollections(int $userId, string $tenantId = 'default'): array;

    public function findCollection(int $collectionId, int $userId, string $tenantId = 'default'): ?BookmarkCollection;

    public function createCollection(int $userId, string $name, string $tenantId = 'default'): BookmarkCollection;

    public function renameCollection(int $collectionId, int $userId, string $name, string $tenantId = 'default'): ?BookmarkCollection;

    public function deleteCollection(int $collectionId, int $userId, string $tenantId = 'default'): bool;

    public function addItem(int $collectionId, int $userId, int $threadId, string $tenantId = 'default'): bool;

    public function removeItem(int $collectionId, int $userId, int $threadId, string $tenantId = 'default'): bool;

    public function listItems(int $collectionId, int $userId, string $tenantId = 'default'): array;

    public function getNote(int $userId, int $threadId, string $tenantId = 'default'): ?BookmarkNote;

    public function saveNote(BookmarkNote $note): void;
}
