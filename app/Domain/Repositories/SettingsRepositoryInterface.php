<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\SystemSetting;

interface SettingsRepositoryInterface extends RepositoryInterface
{
    public function findByKey(string $keyName): ?SystemSetting;

    public function upsert(string $keyName, string $value): void;

    public function allAsMap(): array;
}
