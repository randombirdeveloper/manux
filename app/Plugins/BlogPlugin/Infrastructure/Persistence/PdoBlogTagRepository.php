<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use PDO;

class PdoBlogTagRepository implements BlogTagRepositoryInterface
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

    public function findById(int $id): ?BlogTag
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_tags WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("SELECT * FROM blog_tags WHERE id IN ({$placeholders})");
        $stmt->execute($cleanIds);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $tag = $this->hydrate($row);
            $results[$tag->getId()] = $tag;
        }

        return $results;
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogTag
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_tags WHERE slug = :slug AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['slug' => $slug, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByName(string $name, string $tenantId = 'default'): ?BlogTag
    {
        $stmt = $this->pdo->prepare('SELECT * FROM blog_tags WHERE LOWER(name) = LOWER(:name) AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute(['name' => trim($name), 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function all(string $tenantId = 'default'): array
    {
        $stmt = $this->pdo->prepare('SELECT t.*,
            (SELECT COUNT(DISTINCT p.id) FROM blog_posts p
             INNER JOIN blog_post_revisions r ON r.id = COALESCE(p.published_revision_id, p.current_revision_id)
             INNER JOIN blog_revision_tags rt ON rt.revision_id = r.id
             WHERE rt.tag_id = t.id AND p.status = "published" AND p.deleted_at IS NULL) as post_count
            FROM blog_tags t
            WHERE t.tenant_id = :tenant_id
            ORDER BY t.name ASC');
        $stmt->execute(['tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        foreach ($rows as $row) {
            $tag = $this->hydrate($row);
            $tag->setPostCount((int)($row['post_count'] ?? 0));
            $results[] = $tag;
        }

        return $results;
    }

    public function save(BlogTag $tag): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO blog_tags (
            tenant_id, name, slug, color, style, created_at, updated_at
        ) VALUES (
            :tenant_id, :name, :slug, :color, :style, :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $tag->getTenantId(),
            'name' => $tag->getName(),
            'slug' => $tag->getSlug(),
            'color' => $tag->getColor(),
            'style' => $tag->getStyle()->value,
            'created_at' => $tag->getCreatedAt(),
            'updated_at' => $tag->getUpdatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $tag->setId($id);
        return $id;
    }

    public function update(BlogTag $tag): bool
    {
        if ($tag->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE blog_tags SET
            tenant_id = :tenant_id,
            name = :name,
            slug = :slug,
            color = :color,
            style = :style,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $tag->getId(),
            'tenant_id' => $tag->getTenantId(),
            'name' => $tag->getName(),
            'slug' => $tag->getSlug(),
            'color' => $tag->getColor(),
            'style' => $tag->getStyle()->value,
            'updated_at' => $tag->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM blog_tags WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function findOrCreateMultiple(array $tagNames, string $tenantId = 'default'): array
    {
        $tags = [];
        $now = date('Y-m-d H:i:s');

        foreach ($tagNames as $name) {
            $cleanName = trim((string)$name);
            if ($cleanName === '') {
                continue;
            }

            $existing = $this->findByName($cleanName, $tenantId);
            if ($existing !== null) {
                $tags[] = $existing;
                continue;
            }

            $replaced = preg_replace('/[^A-Za-z0-9-]+/', '-', $cleanName);
            $slug = strtolower(trim((string)$replaced, '-'));
            if ($slug === '') {
                $slug = 'tag-' . bin2hex(random_bytes(4));
            }

            $newTag = new BlogTag(
                null,
                $tenantId,
                $cleanName,
                $slug,
                '#64748b',
                BlogTagStyle::LIGHT,
                $now,
                $now
            );

            $id = $this->save($newTag);
            $newTag->setId($id);
            $tags[] = $newTag;
        }

        return $tags;
    }

    private function hydrate(array $row): BlogTag
    {
        return new BlogTag(
            (int)$row['id'],
            (string)$row['tenant_id'],
            (string)$row['name'],
            (string)$row['slug'],
            (string)($row['color'] ?? '#64748b'),
            BlogTagStyle::from((string)($row['style'] ?? 'light')),
            (string)$row['created_at'],
            (string)$row['updated_at']
        );
    }
}
