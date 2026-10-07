<?php

declare(strict_types=1);

namespace App\Seo;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use PDO;

final class SeoDataPreloader
{
    private ?EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|PDO|null $source = null)
    {
        if ($source instanceof EntityStoreInterface) {
            $this->entityStore = $source;
        } elseif ($source instanceof Connection) {
            $this->entityStore = new EntityManager($source);
        } elseif ($source instanceof PDO) {
            $this->entityStore = new EntityManager(new Connection($source));
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->entityStore = new EntityManager(app(Connection::class));
        } else {
            $this->entityStore = null;
        }
    }

    public function preloadThreadSeo(array $threadIds): array
    {
        $validIds = array_values(array_filter(array_map('intval', $threadIds), static fn (int $id): bool => $id > 0));
        if (empty($validIds) || $this->entityStore === null) {
            return [];
        }

        $rows = $this->entityStore->query('thread_seo')->whereIn('thread_id', $validIds)->get();
        $results = [];
        foreach ($rows as $row) {
            $results[(int)$row['thread_id']] = $row;
        }

        return $results;
    }

    public function preloadCategorySeo(array $categoryIds): array
    {
        $validIds = array_values(array_filter(array_map('intval', $categoryIds), static fn (int $id): bool => $id > 0));
        if (empty($validIds) || $this->entityStore === null) {
            return [];
        }

        $rows = $this->entityStore->query('category_seo')->whereIn('category_id', $validIds)->get();
        $results = [];
        foreach ($rows as $row) {
            $results[(int)$row['category_id']] = $row;
        }

        return $results;
    }

    public function preloadUsers(array $userIds): array
    {
        $validIds = array_values(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0));
        if (empty($validIds) || $this->entityStore === null) {
            return [];
        }

        $rows = $this->entityStore->query('users')
            ->select('id', 'username', 'email', 'avatar')
            ->whereIn('id', $validIds)
            ->get();

        $results = [];
        foreach ($rows as $row) {
            $results[(int)$row['id']] = $row;
        }

        return $results;
    }
}
