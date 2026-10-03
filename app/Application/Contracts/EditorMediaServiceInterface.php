<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\DTOs\EditorMedia;

interface EditorMediaServiceInterface
{
    public function uploadFile(array $fileData, ?int $userId = null, string $tenantId = 'default'): EditorMedia;

    public function uploadBase64(string $base64Data, string $filename = 'image.png', ?int $userId = null, string $tenantId = 'default'): EditorMedia;

    public function deleteMedia(int $attachmentId, ?int $userId = null, bool $isAdmin = false, string $tenantId = 'default'): bool;

    public function cleanupPending(int $olderThanHours = 24): int;
}
