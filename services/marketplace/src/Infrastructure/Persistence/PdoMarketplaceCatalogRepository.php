<?php

declare(strict_types=1);

namespace Marketplace\Infrastructure\Persistence;

use Marketplace\Domain\Enums\CatalogVisibility;
use Marketplace\Domain\Enums\ExtensionVersionStatus;
use Marketplace\Domain\Enums\MarketplaceExtensionStatus;
use Marketplace\Domain\Repository\MarketplaceCatalogRepositoryInterface;
use PDO;

final class PdoMarketplaceCatalogRepository implements MarketplaceCatalogRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function searchPublishedExtensions(string $query, string $category, int $cursor, int $limit): array
    {
        $sql = '
            SELECT e.*, p.name as publisher_name, p.slug as publisher_slug, p.is_verified as publisher_verified,
                   ev.version as latest_version, ev.digest as latest_digest, ev.manifest as latest_manifest
            FROM extensions e
            JOIN publisher_organizations p ON p.id = e.publisher_id
            LEFT JOIN extension_versions ev ON ev.extension_id = e.id AND ev.status = :ver_status
            WHERE e.status = :ext_status AND e.visibility = :visibility
        ';
        $params = [
            'ver_status' => ExtensionVersionStatus::PUBLISHED->value,
            'ext_status' => MarketplaceExtensionStatus::ACTIVE->value,
            'visibility' => CatalogVisibility::PUBLIC->value,
        ];

        if ($query !== '') {
            $sql .= ' AND (e.name LIKE :q OR e.description LIKE :q OR e.slug LIKE :q)';
            $params['q'] = "%{$query}%";
        }

        if ($category !== '') {
            $sql .= ' AND e.category = :category';
            $params['category'] = $category;
        }

        if ($cursor > 0) {
            $sql .= ' AND e.id < :cursor';
            $params['cursor'] = $cursor;
        }

        $sql .= ' ORDER BY e.id DESC LIMIT ' . ($limit + 1);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findActiveExtensionBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('
            SELECT e.*, p.name as publisher_name, p.slug as publisher_slug, p.is_verified as publisher_verified
            FROM extensions e
            JOIN publisher_organizations p ON p.id = e.publisher_id
            WHERE e.slug = :slug AND e.status = :status
            LIMIT 1
        ');
        $stmt->execute([
            'slug' => $slug,
            'status' => MarketplaceExtensionStatus::ACTIVE->value,
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function findPublishedVersionsByExtensionId(int $extensionId): array
    {
        $stmt = $this->pdo->prepare('
            SELECT * FROM extension_versions
            WHERE extension_id = :ext_id AND status = :status
            ORDER BY id DESC
        ');
        $stmt->execute([
            'ext_id' => $extensionId,
            'status' => ExtensionVersionStatus::PUBLISHED->value,
        ]);
        return $stmt->fetchAll();
    }

    public function findPublishedVersionsBySlug(string $slug): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ev.*, e.slug as ext_slug FROM extension_versions ev JOIN extensions e ON e.id = ev.extension_id WHERE e.slug = :slug AND ev.status = :status ORDER BY ev.id DESC'
        );
        $stmt->execute(['slug' => $slug, 'status' => ExtensionVersionStatus::PUBLISHED->value]);
        return $stmt->fetchAll();
    }

    public function findPublishedPackage(string $slug, string $version): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ev.*, e.slug as ext_slug, e.name as ext_name FROM extension_versions ev JOIN extensions e ON e.id = ev.extension_id WHERE e.slug = :slug AND ev.version = :version AND ev.status = :status LIMIT 1'
        );
        $stmt->execute(['slug' => $slug, 'version' => $version, 'status' => ExtensionVersionStatus::PUBLISHED->value]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function findAdvisories(?string $extensionSlug = null): array
    {
        $sql = 'SELECT a.*, e.slug as extension_slug, e.name as extension_name FROM security_advisories a JOIN extensions e ON e.id = a.extension_id';
        $params = [];
        if ($extensionSlug !== null && $extensionSlug !== '') {
            $sql .= ' WHERE e.slug = :slug';
            $params['slug'] = $extensionSlug;
        }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY a.id DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function insertExtension(int $publisherId, string $slug, string $name, string $description, string $category, string $repoUrl, string $now): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO extensions (slug, publisher_id, name, description, category, repository_url, visibility, status, created_at, updated_at) VALUES (:slug, :pub_id, :name, :description, :category, :repo, :visibility, :status, :created_at, :updated_at)'
        );
        $stmt->execute([
            'slug' => $slug,
            'pub_id' => $publisherId,
            'name' => $name,
            'description' => $description,
            'category' => $category,
            'repo' => $repoUrl,
            'visibility' => CatalogVisibility::PUBLIC->value,
            'status' => MarketplaceExtensionStatus::ACTIVE->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }
}
