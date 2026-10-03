<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogMedia;
use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogMediaRepositoryInterface;
use PDO;

class PdoBlogMediaRepository implements BlogMediaRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }
    }

    public function findById(int $id): ?BlogMedia
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_media')
            ->where('id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByChecksum(string $checksum, string $tenantId = 'default'): ?BlogMedia
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_media')
            ->where('checksum', $checksum)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(BlogMedia $media): int
    {
        $id = (new QueryBuilder($this->connection))
            ->table('blog_media')
            ->insertGetId([
                'tenant_id' => $media->getTenantId(),
                'author_id' => $media->getAuthorId(),
                'filename' => $media->getFilename(),
                'filepath' => $media->getFilepath(),
                'file_size' => $media->getFileSize(),
                'mime_type' => $media->getMimeType(),
                'role' => $media->getRole()->value,
                'checksum' => $media->getChecksum(),
                'created_at' => $media->getCreatedAt(),
            ]);

        $intId = (int)$id;
        $media->setId($intId);
        return $intId;
    }

    public function delete(int $id): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('blog_media')
            ->where('id', $id)
            ->delete();

        return $affected >= 0;
    }

    public function findByAuthor(int $authorId, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_media')
            ->where('author_id', $authorId)
            ->where('tenant_id', $tenantId)
            ->orderBy('created_at', 'DESC')
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $results[] = $this->hydrate($row);
        }

        return $results;
    }

    private function hydrate(array $row): BlogMedia
    {
        return new BlogMedia(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (int)$row['author_id'],
            (string)$row['filename'],
            (string)$row['filepath'],
            (int)($row['file_size'] ?? 0),
            (string)$row['mime_type'],
            BlogMediaRole::from((string)($row['role'] ?? 'inline')),
            (string)$row['checksum'],
            (string)$row['created_at']
        );
    }
}
