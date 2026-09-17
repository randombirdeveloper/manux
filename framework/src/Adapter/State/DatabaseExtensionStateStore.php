<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Contracts\Extension\ExtensionStateStoreInterface;
use PDO;

final class DatabaseExtensionStateStore implements ExtensionStateStoreInterface
{
    private const DEFAULT_REVISION = 1;
    private const STATE_ACTIVE = 1;
    private const STATE_INACTIVE = 0;

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->ensureTableExists();
    }

    public function getActiveExtensionIds(): array
    {
        $stmt = $this->pdo->prepare('SELECT extension_id FROM extension_states WHERE is_active = :active ORDER BY id ASC');
        $stmt->execute([':active' => self::STATE_ACTIVE]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function getRevision(): int
    {
        $stmt = $this->pdo->query('SELECT MAX(revision) as rev FROM extension_states');
        $val = $stmt ? $stmt->fetchColumn() : null;
        return $val !== false && $val !== null ? (int)$val : self::DEFAULT_REVISION;
    }

    public function activate(string $extensionId): int
    {
        $newRevision = $this->getRevision() + 1;
        $driver = (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $stmt = $this->pdo->prepare('INSERT INTO extension_states (extension_id, is_active, revision, updated_at) VALUES (:id, :active, :rev, :now) ON CONFLICT(extension_id) DO UPDATE SET is_active = :active, revision = :rev, updated_at = :now');
        } else {
            $stmt = $this->pdo->prepare('INSERT INTO extension_states (extension_id, is_active, revision, updated_at) VALUES (:id, :active, :rev, :now) ON DUPLICATE KEY UPDATE is_active = :active, revision = :rev, updated_at = :now');
        }

        $stmt->execute([
            ':id' => $extensionId,
            ':active' => self::STATE_ACTIVE,
            ':rev' => $newRevision,
            ':now' => date('Y-m-d H:i:s'),
        ]);

        return $newRevision;
    }

    public function deactivate(string $extensionId): int
    {
        $newRevision = $this->getRevision() + 1;
        $stmt = $this->pdo->prepare('UPDATE extension_states SET is_active = :inactive, revision = :rev, updated_at = :now WHERE extension_id = :id');
        $stmt->execute([
            ':id' => $extensionId,
            ':inactive' => self::STATE_INACTIVE,
            ':rev' => $newRevision,
            ':now' => date('Y-m-d H:i:s'),
        ]);

        return $newRevision;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        $stmt = $this->pdo->prepare('SELECT is_active FROM extension_states WHERE extension_id = :id');
        $stmt->execute([':id' => $extensionId]);
        $val = $stmt->fetchColumn();
        return $val !== false && (int)$val === self::STATE_ACTIVE;
    }

    public function commit(string $scope, int $expectedRevision, array $activeExtensionIds): bool
    {
        $currentRevision = $this->getRevision();
        if ($currentRevision !== $expectedRevision) {
            throw new \Framework\Contracts\Extension\StateConflictException(
                "State conflict: expected revision {$expectedRevision}, found {$currentRevision}"
            );
        }

        $newRevision = $expectedRevision + 1;
        $now = date('Y-m-d H:i:s');
        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec('UPDATE extension_states SET is_active = 0, revision = ' . $newRevision . ', updated_at = ' . $this->pdo->quote($now));
            foreach ($activeExtensionIds as $extId) {
                $this->activate((string)$extId);
            }
            $this->pdo->commit();
            return true;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function ensureTableExists(): void
    {
        $driver = (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS extension_states (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                extension_id VARCHAR(100) NOT NULL UNIQUE,
                is_active INTEGER NOT NULL DEFAULT 1,
                revision INTEGER NOT NULL DEFAULT 1,
                updated_at DATETIME NOT NULL
            )');
        } else {
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS extension_states (
                id INT AUTO_INCREMENT PRIMARY KEY,
                extension_id VARCHAR(100) NOT NULL UNIQUE,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                revision INT NOT NULL DEFAULT 1,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        }
    }
}
