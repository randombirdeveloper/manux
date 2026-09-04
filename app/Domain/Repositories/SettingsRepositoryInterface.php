<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\SystemSetting;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface as CanonicalSettingsRepositoryInterface;

interface SettingsRepositoryInterface extends CanonicalSettingsRepositoryInterface, RepositoryInterface
{
    public function findByKey(string $keyName): ?SystemSetting;

    public function upsert(string $keyName, string $value): void;

    public function allAsMap(): array;
}
