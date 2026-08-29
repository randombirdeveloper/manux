<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface MediaManagerInterface
{
    public function getMediaFiles(): array;
    public function deleteFile(string $fileName): bool;
    public function cleanOrphans(): int;
}
