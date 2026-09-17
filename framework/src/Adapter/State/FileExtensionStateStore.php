<?php

declare(strict_types=1);

namespace Framework\Adapter\State;

use Framework\Contracts\Extension\ExtensionStateStoreInterface;

final class FileExtensionStateStore implements ExtensionStateStoreInterface
{
    private const DEFAULT_REVISION = 1;
    private const KEY_REVISION = 'revision';
    private const KEY_ACTIVE = 'active';

    private ?string $filePath;
    private int $revision = self::DEFAULT_REVISION;
    private array $active = [];

    public function __construct(?string $filePath = null, array $defaultActive = [])
    {
        $this->filePath = $filePath;
        $this->active = $defaultActive;

        if ($this->filePath !== null && file_exists($this->filePath)) {
            $raw = file_get_contents($this->filePath);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->revision = (int)($decoded[self::KEY_REVISION] ?? self::DEFAULT_REVISION);
                    $this->active = (array)($decoded[self::KEY_ACTIVE] ?? []);
                }
            }
        }
    }

    public function getActiveExtensionIds(): array
    {
        return array_values(array_unique($this->active));
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function activate(string $extensionId): int
    {
        if (!in_array($extensionId, $this->active, true)) {
            $this->active[] = $extensionId;
            $this->revision++;
            $this->save();
        }
        return $this->revision;
    }

    public function deactivate(string $extensionId): int
    {
        $key = array_search($extensionId, $this->active, true);
        if ($key !== false) {
            unset($this->active[$key]);
            $this->active = array_values($this->active);
            $this->revision++;
            $this->save();
        }
        return $this->revision;
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->active, true);
    }

    public function commit(string $scope, int $expectedRevision, array $activeExtensionIds): bool
    {
        if ($this->revision !== $expectedRevision) {
            throw new \Framework\Contracts\Extension\StateConflictException(
                "State conflict: expected revision {$expectedRevision}, found {$this->revision}"
            );
        }

        $this->active = array_values(array_unique(array_filter($activeExtensionIds, 'is_string')));
        $this->revision++;
        $this->save();

        return true;
    }

    private function save(): void
    {
        if ($this->filePath === null) {
            return;
        }

        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $data = [
            self::KEY_REVISION => $this->revision,
            self::KEY_ACTIVE => $this->active,
        ];

        file_put_contents($this->filePath, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
    }
}
