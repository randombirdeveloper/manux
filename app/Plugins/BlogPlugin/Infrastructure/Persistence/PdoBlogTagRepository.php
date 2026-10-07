<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use PDO;

class PdoBlogTagRepository implements BlogTagRepositoryInterface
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

    public function findById(int $id): ?BlogTag
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->where('id', $id)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByIds(array $ids): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $rows = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->whereIn('id', $cleanIds)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $tag = $this->hydrate($row);
            $results[$tag->getId()] = $tag;
        }

        return $results;
    }

    public function findBySlug(string $slug, string $tenantId = 'default'): ?BlogTag
    {
        $row = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->where('slug', $slug)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function findByName(string $name, string $tenantId = 'default'): ?BlogTag
    {
        $cleanName = mb_strtolower(trim($name));
        $row = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->where('LOWER(name)', $cleanName)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$row) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function all(string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('blog_tags', 't')
            ->select('t.*')
            ->selectSub(function (QueryBuilder $sub): void {
                $sub->table('blog_posts', 'p')
                    ->join('blog_post_revisions', function (JoinClause $j): void {
                        $j->on('r.id', '=', 'COALESCE(p.published_revision_id, p.current_revision_id)');
                    }, 'r')
                    ->join('blog_revision_tags', function (JoinClause $j): void {
                        $j->on('rt.revision_id', '=', 'r.id')
                            ->whereColumn('rt.tag_id', '=', 't.id');
                    }, 'rt')
                    ->select(new Expression('COUNT(DISTINCT p.id)'))
                    ->where('p.status', 'published')
                    ->whereNull('p.deleted_at');
            }, 'post_count')
            ->where('t.tenant_id', $tenantId)
            ->orderBy('t.name', 'ASC')
            ->get();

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
        $id = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->insertGetId([
                'tenant_id' => $tag->getTenantId(),
                'name' => $tag->getName(),
                'slug' => $tag->getSlug(),
                'color' => $tag->getColor(),
                'style' => $tag->getStyle()->value,
                'created_at' => $tag->getCreatedAt(),
                'updated_at' => $tag->getUpdatedAt(),
            ]);

        $intId = (int)$id;
        $tag->setId($intId);
        return $intId;
    }

    public function update(BlogTag $tag): bool
    {
        if ($tag->getId() === null) {
            return false;
        }

        $affected = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->where('id', $tag->getId())
            ->update([
                'tenant_id' => $tag->getTenantId(),
                'name' => $tag->getName(),
                'slug' => $tag->getSlug(),
                'color' => $tag->getColor(),
                'style' => $tag->getStyle()->value,
                'updated_at' => $tag->getUpdatedAt(),
            ]);

        return $affected >= 0;
    }

    public function delete(int $id): bool
    {
        $affected = (new QueryBuilder($this->connection))
            ->table('blog_tags')
            ->where('id', $id)
            ->delete();

        return $affected >= 0;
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
