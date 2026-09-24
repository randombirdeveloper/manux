<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Domain\Entities\MediaPreset;
use App\Domain\Media\MediaPresetRepositoryInterface;
use PDO;

final class DatabaseMediaPresetRepository implements MediaPresetRepositoryInterface
{
    private ?PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } else {
            try {
                $conn = Connection::getSharedInstance() ?? new Connection();
                $pdo = $conn->getPdo();
                $this->pdo = $pdo instanceof PDO ? $pdo : null;
            } catch (\Throwable) {
                $this->pdo = null;
            }
        }
    }

    public function findById(int $id): ?MediaPreset
    {
        if ($this->pdo === null) {
            return null;
        }

        try {
            $stmt = $this->pdo->prepare('SELECT * FROM media_presets WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($row) ? $this->mapRowToEntity($row) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function findBySlug(string $slug): ?MediaPreset
    {
        if ($this->pdo === null) {
            return null;
        }

        try {
            $stmt = $this->pdo->prepare('SELECT * FROM media_presets WHERE slug = :slug LIMIT 1');
            $stmt->execute(['slug' => $slug]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return is_array($row) ? $this->mapRowToEntity($row) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getByType(string $type, bool $activeOnly = true): array
    {
        if ($this->pdo === null) {
            return [];
        }

        try {
            $sql = 'SELECT * FROM media_presets WHERE type = :type';
            if ($activeOnly) {
                $sql .= ' AND is_active = 1';
            }
            $sql .= ' ORDER BY id ASC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['type' => $type]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function getAvatars(?string $category = null, bool $activeOnly = true): array
    {
        if ($this->pdo === null) {
            return [];
        }

        try {
            $sql = 'SELECT * FROM media_presets WHERE type = \'avatar\'';
            $params = [];

            if ($activeOnly) {
                $sql .= ' AND is_active = 1';
            }

            if ($category !== null && $category !== '' && $category !== 'all') {
                $sql .= ' AND category = :category';
                $params['category'] = $category;
            }

            $sql .= ' ORDER BY id ASC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function getBanners(?string $category = null, bool $activeOnly = true): array
    {
        if ($this->pdo === null) {
            return [];
        }

        try {
            $sql = 'SELECT * FROM media_presets WHERE type = \'banner\'';
            $params = [];

            if ($activeOnly) {
                $sql .= ' AND is_active = 1';
            }

            if ($category !== null && $category !== '' && $category !== 'all') {
                $sql .= ' AND category = :category';
                $params['category'] = $category;
            }

            $sql .= ' ORDER BY id ASC';

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            return array_map([$this, 'mapRowToEntity'], is_array($rows) ? $rows : []);
        } catch (\Throwable) {
            return [];
        }
    }

    public function save(MediaPreset $preset): bool
    {
        if ($this->pdo === null) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $preset->updated_at = $now;

        try {
            if ($preset->id !== null && $preset->id > 0) {
                $stmt = $this->pdo->prepare('UPDATE media_presets SET type = :type, slug = :slug, title = :title, category = :category, image_path = :image_path, is_active = :is_active, updated_at = :updated_at WHERE id = :id');
                return $stmt->execute([
                    'id' => $preset->id,
                    'type' => $preset->type,
                    'slug' => $preset->slug,
                    'title' => $preset->title,
                    'category' => $preset->category,
                    'image_path' => $preset->image_path,
                    'is_active' => $preset->is_active,
                    'updated_at' => $preset->updated_at,
                ]);
            }

            $stmt = $this->pdo->prepare('INSERT INTO media_presets (type, slug, title, category, image_path, is_active, created_at, updated_at) VALUES (:type, :slug, :title, :category, :image_path, :is_active, :created_at, :updated_at)');
            $success = $stmt->execute([
                'type' => $preset->type,
                'slug' => $preset->slug,
                'title' => $preset->title,
                'category' => $preset->category,
                'image_path' => $preset->image_path,
                'is_active' => $preset->is_active,
                'created_at' => $preset->created_at !== '' ? $preset->created_at : $now,
                'updated_at' => $now,
            ]);

            if ($success) {
                $preset->id = (int)$this->pdo->lastInsertId();
            }

            return $success;
        } catch (\Throwable) {
            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($this->pdo === null) {
            return false;
        }

        try {
            $stmt = $this->pdo->prepare('DELETE FROM media_presets WHERE id = :id');
            return $stmt->execute(['id' => $id]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function toggle(int $id): bool
    {
        if ($this->pdo === null) {
            return false;
        }

        try {
            $stmt = $this->pdo->prepare('UPDATE media_presets SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END, updated_at = :now WHERE id = :id');
            return $stmt->execute([
                'id' => $id,
                'now' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasSlug(string $slug, ?int $excludeId = null): bool
    {
        if ($this->pdo === null) {
            return false;
        }

        try {
            $sql = 'SELECT COUNT(*) FROM media_presets WHERE slug = :slug';
            $params = ['slug' => $slug];

            if ($excludeId !== null) {
                $sql .= ' AND id != :id';
                $params['id'] = $excludeId;
            }

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            return ((int)$stmt->fetchColumn()) > 0;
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
