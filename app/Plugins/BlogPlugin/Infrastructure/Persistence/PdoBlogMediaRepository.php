<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogMedia;
use App\Plugins\BlogPlugin\Domain\Enums\BlogMediaRole;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogMediaRepositoryInterface;
use PDO;

class PdoBlogMediaRepository implements BlogMediaRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function findById(int $id): ?BlogMedia
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_media WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByChecksum(string $checksum, string $tenantId = 'default'): ?BlogMedia
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_media WHERE checksum = :checksum AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['checksum' => $checksum, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function save(BlogMedia $media): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO blog_media (
            tenant_id, author_id, filename, filepath, file_size, mime_type, role, checksum, created_at
        ) VALUES (
            :tenant_id, :author_id, :filename, :filepath, :file_size, :mime_type, :role, :checksum, :created_at
        )');

        $stmt->execute([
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

        $id = (int)$this->pdo->lastInsertId();
        $media->setId($id);
        return $id;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM blog_media WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function findByAuthor(int $authorId, string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_media WHERE author_id = :author_id AND tenant_id = :tenant_id ORDER BY created_at DESC');
        $stmt->execute([
            'author_id' => $authorId,
            'tenant_id' => $tenantId,
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
