<?php

declare(strict_types=1);

namespace App\Security\Session;

use App\Core\Path;
use SessionHandlerInterface;

final class DedicatedFileSessionHandler implements SessionHandlerInterface
{
    private string $savePath;
    private ?string $readId = null;
    private ?string $readHash = null;

    public function __construct(?string $savePath = null)
    {
        $this->savePath = $savePath ?? Path::storage('framework/sessions');
    }

    public function open(string $path, string $name): bool
    {
        if (!is_dir($this->savePath) && !@mkdir($this->savePath, 0775, true) && !is_dir($this->savePath)) {
            return false;
        }
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $data = $this->readFromDisk($id);
        $this->readId = $id;
        $this->readHash = hash('xxh3', $data);

        return $data;
    }

    private function readFromDisk(string $id): string
    {
        $file = $this->resolveSessionFile($id);
        if (!is_file($file)) {
            return '';
        }

        $handle = @fopen($file, 'rb');
        if ($handle === false) {
            return '';
        }

        if (!flock($handle, LOCK_SH)) {
            fclose($handle);
            return '';
        }

        try {
            $data = stream_get_contents($handle);
            return is_string($data) ? $data : '';
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function write(string $id, string $data): bool
    {
        if (!is_dir($this->savePath) && !@mkdir($this->savePath, 0775, true) && !is_dir($this->savePath)) {
            return false;
        }

        $file = $this->resolveSessionFile($id);
        if ($this->readId === $id && $this->readHash === hash('xxh3', $data) && is_file($file)) {
            return @touch($file);
        }

        $handle = @fopen($file, 'cb');
        if ($handle === false) {
            return false;
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            return false;
        }

        try {
            ftruncate($handle, 0);
            rewind($handle);
            $written = fwrite($handle, $data);
            fflush($handle);
            @chmod($file, 0600);
            return $written !== false;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function destroy(string $id): bool
    {
        $file = $this->resolveSessionFile($id);
        if (is_file($file)) {
            @unlink($file);
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        if (!is_dir($this->savePath)) {
            return 0;
        }

        $cutoff = time() - max(60, $max_lifetime);
        $removed = 0;

        foreach (glob($this->savePath . '/sess_*') ?: [] as $file) {
            if (is_file($file) && (int)@filemtime($file) < $cutoff) {
                if (@unlink($file)) {
                    $removed++;
                }
            }
        }

        return $removed;
    }

    private function resolveSessionFile(string $id): string
    {
        $safeId = (string)preg_replace('/[^a-zA-Z0-9,-]/', '', $id);
        if ($safeId === '') {
            $safeId = hash('sha256', $id);
        }
        return $this->savePath . '/sess_' . $safeId;
    }
}
