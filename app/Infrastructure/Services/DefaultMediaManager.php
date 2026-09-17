<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\MediaManagerInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;
use Throwable;

class DefaultMediaManager implements MediaManagerInterface
{
    private ?EntityStoreInterface $entityStore;
    private string $uploadDir;

    public function __construct(EntityStoreInterface|\App\Database\Connection|null $entityStoreOrConnection = null, ?string $uploadDir = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof \App\Database\Connection) {
            $this->entityStore = new \App\Database\EntityManager($entityStoreOrConnection);
        } elseif (app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = null;
        }
        $this->uploadDir = $uploadDir ?? \App\Core\Path::storage('uploads');

        if (!is_dir($this->uploadDir)) {
            @mkdir($this->uploadDir, 0755, true);
        }
    }

    public function getMediaFiles(): array
    {
        $result = [];
        $files = glob($this->uploadDir . '/*');
        if ($files === false) {
            return [];
        }

        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
        foreach ($files as $file) {
            if (!is_file($file) || str_ends_with($file, '.gitkeep')) {
                continue;
            }

            $name = basename($file);
            $size = (int)filesize($file);
            $mtime = (int)filemtime($file);
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            $result[] = [
                'name' => $name,
                'bytes' => $size,
                'size' => $this->formatBytes($size),
                'mime' => mime_content_type($file) ?: 'application/octet-stream',
                'date' => date('Y-m-d H:i', $mtime),
                'is_image' => in_array($ext, $imageExts, true),
                'url' => '/storage/uploads/' . $name,
            ];
        }

        return $result;
    }

    public function deleteFile(string $fileName): bool
    {
        $file = basename($fileName);
        $target = $this->uploadDir . '/' . $file;

        if ($file !== '' && is_file($target) && !str_ends_with($file, '.gitkeep')) {
            return @unlink($target);
        }
        return false;
    }

    public function cleanOrphans(): int
    {
        $files = $this->getMediaFiles();
        $deletedCount = 0;

        try {
            if ($this->entityStore === null) {
                return 0;
            }

            $users = $this->entityStore->findBy(User::class, ['avatar' => ['operator' => 'IS NOT NULL']]);
            $avatars = array_values(array_filter(array_map(static fn (User $u): ?string => $u->avatar, $users)));

            $posts = $this->entityStore->findAll(Post::class);
            $allContent = implode(' ', array_map(static fn (Post $p): string => $p->content, $posts));

            foreach ($files as $file) {
                $name = (string)$file['name'];
                $isReferenced = in_array($name, $avatars, true) || str_contains($allContent, $name);
                if (!$isReferenced) {
                    $target = $this->uploadDir . '/' . $name;
                    if (is_file($target) && !str_ends_with($name, '.gitkeep')) {
                        try {
                            unlink($target);
                            $deletedCount++;
                        } catch (Throwable $e) {
                            error_log((string)__('errors.internal_error') . ': ' . $target . ' - ' . $e->getMessage());
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            $deletedCount = 0;
        }

        return $deletedCount;
    }

    public function getStorageStats(): array
    {
        $files = $this->getMediaFiles();
        $totalBytes = 0;
        foreach ($files as $f) {
            $totalBytes += (int)$f['bytes'];
        }

        return [
            'total_files' => count($files),
            'total_bytes' => $totalBytes,
            'formatted_size' => $this->formatBytes($totalBytes),
            'upload_dir' => $this->uploadDir,
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = min((int)floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
    }
}
