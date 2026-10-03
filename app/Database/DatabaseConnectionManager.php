<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

final class DatabaseConnectionManager
{
    private static ?self $instance = null;
    private int $pinnedUntil = 0;

    public function __construct(
        private readonly DatabaseManagerInterface $manager
    ) {
    }

    public static function getInstance(?DatabaseManagerInterface $manager = null): self
    {
        if (self::$instance === null) {
            $dbManager = $manager ?? (function_exists('app') && app()->has(DatabaseManagerInterface::class)
                ? app(DatabaseManagerInterface::class)
                : new DatabaseManager());
            self::$instance = new self($dbManager);
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function getWritePdo(): PDO|MemoryPdo
    {
        return $this->manager->pdo('write');
    }

    public function getReadPdo(): PDO|MemoryPdo
    {
        if ($this->isPinnedToMaster()) {
            return $this->getWritePdo();
        }

        try {
            return $this->manager->pdo('read');
        } catch (\Throwable) {
            return $this->getWritePdo();
        }
    }

    public function pinToMasterFor(int $seconds = 5): void
    {
        $this->pinnedUntil = time() + max(1, $seconds);
    }

    public function isPinnedToMaster(): bool
    {
        return time() < $this->pinnedUntil;
    }

    public function getManager(): DatabaseManagerInterface
    {
        return $this->manager;
    }
}
