<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\StreamInterface;
use Psr\Http\Message\UploadedFileInterface;
use RuntimeException;

final class Psr7UploadedFile implements UploadedFileInterface
{
    private bool $moved = false;

    public function __construct(
        private readonly string $path,
        private readonly ?int $size,
        private readonly int $error,
        private readonly ?string $clientFilename = null,
        private readonly ?string $clientMediaType = null
    ) {
    }

    public function getStream(): StreamInterface
    {
        if ($this->moved) {
            throw new RuntimeException((string)__('errors.storage_write_failed'));
        }

        return new class ($this->path) implements StreamInterface {
            private mixed $resource;

            public function __construct(string $path)
            {
                $resource = fopen($path, 'rb');
                if ($resource === false) {
                    throw new RuntimeException((string)__('errors.internal_error'));
                }
                $this->resource = $resource;
            }

            public function __toString(): string
            {
                try {
                    $this->rewind();
                    return stream_get_contents($this->resource) ?: '';
                } catch (\Throwable) {
                    return '';
                }
            }

            public function close(): void
            {
                if (is_resource($this->resource)) {
                    fclose($this->resource);
                }
            }

            public function detach(): mixed
            {
                $resource = $this->resource;
                $this->resource = null;
                return $resource;
            }

            public function getSize(): ?int
            {
                $stats = is_resource($this->resource) ? fstat($this->resource) : false;
                return is_array($stats) ? (int)$stats['size'] : null;
            }

            public function tell(): int
            {
                $position = ftell($this->resource);
                if ($position === false) {
                    throw new RuntimeException((string)__('errors.internal_error'));
                }
                return $position;
            }

            public function eof(): bool
            {
                return feof($this->resource);
            }

            public function isSeekable(): bool
            {
                return true;
            }

            public function seek(int $offset, int $whence = SEEK_SET): void
            {
                if (fseek($this->resource, $offset, $whence) !== 0) {
                    throw new RuntimeException((string)__('errors.internal_error'));
                }
            }

            public function rewind(): void
            {
                $this->seek(0);
            }

            public function isWritable(): bool
            {
                return false;
            }

            public function write(string $string): int
            {
                throw new RuntimeException((string)__('errors.storage_write_failed'));
            }

            public function isReadable(): bool
            {
                return true;
            }

            public function read(int $length): string
            {
                if ($length <= 0) {
                    return '';
                }
                $contents = fread($this->resource, $length);
                if ($contents === false) {
                    throw new RuntimeException((string)__('errors.internal_error'));
                }
                return $contents;
            }

            public function getContents(): string
            {
                $contents = stream_get_contents($this->resource);
                if ($contents === false) {
                    throw new RuntimeException((string)__('errors.internal_error'));
                }
                return $contents;
            }

            public function getMetadata(?string $key = null): mixed
            {
                $metadata = stream_get_meta_data($this->resource);
                return $key === null ? $metadata : ($metadata[$key] ?? null);
            }
        };
    }

    public function moveTo(string $targetPath): void
    {
        if ($this->moved || $targetPath === '') {
            throw new RuntimeException((string)__('errors.storage_path_invalid'));
        }
        if ($this->error !== UPLOAD_ERR_OK) {
            throw new RuntimeException((string)__('errors.storage_write_failed'));
        }

        $moved = is_uploaded_file($this->path)
            ? move_uploaded_file($this->path, $targetPath)
            : rename($this->path, $targetPath);
        if (!$moved) {
            throw new RuntimeException((string)__('errors.storage_write_failed'));
        }
        $this->moved = true;
    }

    public function getSize(): ?int
    {
        return $this->size;
    }

    public function getError(): int
    {
        return $this->error;
    }

    public function getClientFilename(): ?string
    {
        return $this->clientFilename;
    }

    public function getClientMediaType(): ?string
    {
        return $this->clientMediaType;
    }
}
