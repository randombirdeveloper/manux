<?php

declare(strict_types=1);

namespace App\Plugins\Contracts;

interface SceneSearchProviderInterface
{
    public function getProviderKey(): string;

    public function searchByImage(string $imagePathOrUrl, array $options = []): array;
}
