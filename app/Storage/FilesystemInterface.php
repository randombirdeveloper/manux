<?php

declare(strict_types=1);

namespace App\Storage;

interface FilesystemInterface
{
    public function put(string $path, string $content): bool;
    public function get(string $path): ?string;
    public function delete(string $path): bool;
    public function exists(string $path): bool;
    public function url(string $path): string;
    public function temporaryUrl(string $path, int $expiresInSeconds = 3600): string;
}

