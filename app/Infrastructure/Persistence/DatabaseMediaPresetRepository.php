<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\MediaPreset;
use App\Domain\Media\MediaPresetRepositoryInterface;
use PDO;

final class DatabaseMediaPresetRepository implements MediaPresetRepositoryInterface
{
    private ?Connection $connection;

    public function __construct(Connection|PDO|null $connection = null)
    {
        if ($connection instanceof Connection) {
            $this->connection = $connection;
        } elseif ($connection instanceof PDO) {
            $this->connection = new Connection($connection);
        } else {
            try {
                $this->connection = Connection::getSharedInstance() ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
            } catch (\Throwable) {
                $this->connection = null;
            }
        }
    }

    private function newQueryBuilder(): ?QueryBuilder
    {
        if ($this->connection === null) {
            return null;
        }

        return (new QueryBuilder($this->connection))->table('media_presets');
    }

    public function findById(int $id): ?MediaPreset
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return null;
        }

        try {
            $row = $query->where('id', '=', $id)->first();
            return is_array($row) ? $this->mapRowToEntity($row) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function findBySlug(string $slug): ?MediaPreset
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return null;
        }

        try {
            $row = $query->where('slug', '=', $slug)->first();
            return is_array($row) ? $this->mapRowToEntity($row) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getByType(string $type, bool $activeOnly = true): array
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return [];
        }

        try {
            $query->where('type', '=', $type);
            if ($activeOnly) {
                $query->where('is_active', '=', 1);
            }
            $rows = $query->orderBy('id', 'asc')->get();

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function getAvatars(?string $category = null, bool $activeOnly = true): array
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return [];
        }

        try {
            $query->where('type', '=', 'avatar');
            if ($activeOnly) {
                $query->where('is_active', '=', 1);
            }
            if ($category !== null && $category !== '' && $category !== 'all') {
                $query->where('category', '=', $category);
            }
            $rows = $query->orderBy('id', 'asc')->get();

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function getBanners(?string $category = null, bool $activeOnly = true): array
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return [];
        }

        try {
            $query->where('type', '=', 'banner');
            if ($activeOnly) {
                $query->where('is_active', '=', 1);
            }
            if ($category !== null && $category !== '' && $category !== 'all') {
                $query->where('category', '=', $category);
            }
            $rows = $query->orderBy('id', 'asc')->get();

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function save(MediaPreset $preset): bool
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $preset->updated_at = $now;

        try {
            if ($preset->id !== null && $preset->id > 0) {
                $affected = $query->where('id', '=', $preset->id)->update([
                    'type' => $preset->type,
                    'slug' => $preset->slug,
                    'title' => $preset->title,
                    'category' => $preset->category,
                    'image_path' => $preset->image_path,
                    'is_active' => $preset->is_active,
                    'updated_at' => $preset->updated_at,
                ]);

                return $affected >= 0;
            }

            $id = $query->insertGetId([
                'type' => $preset->type,
                'slug' => $preset->slug,
                'title' => $preset->title,
                'category' => $preset->category,
                'image_path' => $preset->image_path,
                'is_active' => $preset->is_active,
                'created_at' => $preset->created_at !== '' ? $preset->created_at : $now,
                'updated_at' => $now,
            ]);

            if ($id > 0) {
                $preset->id = (int)$id;
                return true;
            }

            return false;
        } catch (\Throwable) {
            return false;
        }
    }

    public function delete(int $id): bool
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return false;
        }

        try {
            return $query->where('id', '=', $id)->delete() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function toggle(int $id): bool
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return false;
        }

        try {
            $affected = $query->where('id', '=', $id)->update([
                'is_active' => new Expression('CASE WHEN is_active = 1 THEN 0 ELSE 1 END'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            return $affected > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasSlug(string $slug, ?int $excludeId = null): bool
    {
        $query = $this->newQueryBuilder();
        if ($query === null) {
            return false;
        }

        try {
            $query->where('slug', '=', $slug);
            if ($excludeId !== null) {
                $query->where('id', '!=', $excludeId);
            }

            return $query->count() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function mapRowToEntity(array $row): MediaPreset
    {
        $preset = new MediaPreset();
        $preset->id = isset($row['id']) ? (int)$row['id'] : null;
        $preset->type = (string)($row['type'] ?? 'avatar');
        $preset->slug = (string)($row['slug'] ?? '');
        $preset->title = (string)($row['title'] ?? '');
        $preset->category = (string)($row['category'] ?? 'other');
        $preset->image_path = (string)($row['image_path'] ?? '');
        $preset->is_active = isset($row['is_active']) ? (int)$row['is_active'] : 1;
        $preset->created_at = (string)($row['created_at'] ?? '');
        $preset->updated_at = (string)($row['updated_at'] ?? '');

        return $preset;
    }
}
