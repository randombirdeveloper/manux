<?php

declare(strict_types=1);

namespace App\Modules\Operations\Domain\Repository;

use App\Domain\Entities\SystemSetting;
use App\Domain\Repositories\RepositoryInterface;

interface SettingsRepositoryInterface extends RepositoryInterface
{
    public function findByKey(string $keyName): ?SystemSetting;

    public function upsert(string $keyName, string $value): void;

    public function allAsMap(): array;

    public function findAll(): array;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function save(object $setting): void;

    public function delete(object $setting): void;
}
