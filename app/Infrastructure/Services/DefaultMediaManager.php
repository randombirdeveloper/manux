<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\MediaManagerInterface;
use App\Database\Connection;
use PDO;
use Throwable;

class DefaultMediaManager implements MediaManagerInterface
{
    private Connection $connection;
    private string $uploadDir;

    public function __construct(?Connection $connection = null, ?string $uploadDir = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->uploadDir = $uploadDir ?? (defined('ROOT_DIR') ? ROOT_DIR . '/storage/uploads' : dirname(__DIR__, 3) . '/storage/uploads');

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
            $pdo = $this->connection->getPdo();
            $stmt1 = $pdo->query('SELECT avatar FROM users WHERE avatar IS NOT NULL');
            $avatars = $stmt1 !== false ? $stmt1->fetchAll(PDO::FETCH_COLUMN) : [];

            $stmt2 = $pdo->query('SELECT content FROM posts');
            $postContents = $stmt2 !== false ? $stmt2->fetchAll(PDO::FETCH_COLUMN) : [];
            $allContent = implode(' ', $postContents);

            foreach ($files as $file) {
                $name = (string)$file['name'];
                $isReferenced = in_array($name, $avatars, true) || str_contains($allContent, $name);
                if (!$isReferenced) {
                    $target = $this->uploadDir . '/' . $name;
                    if (is_file($target) && !str_ends_with($name, '.gitkeep')) {
                        @unlink($target);
                        $deletedCount++;
                    }
                }
            }
        } catch (Throwable $e) {
            $deletedCount = 0;
        }

        return $deletedCount;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }
}
