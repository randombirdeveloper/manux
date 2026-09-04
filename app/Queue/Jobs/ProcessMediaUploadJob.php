<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Storage\FilesystemInterface;
use App\Storage\ImageProcessor;
use RuntimeException;

final class ProcessMediaUploadJob extends Job
{
    public function __construct(public string $filePath)
    {
    }

    public function handle(): void
    {
        if (is_file($this->filePath)) {
            $this->processLocalFile();
            return;
        }
        $filesystem = function_exists('app') && app()->has(FilesystemInterface::class)
            ? app(FilesystemInterface::class)
            : new \App\Storage\LocalDriver(dirname(__DIR__, 3) . '/public/uploads');
        $content = $filesystem->get($this->filePath);
        if ($content === null) {
            return;
        }

        $temporaryBase = tempnam(sys_get_temp_dir(), 'media-job-');
        if ($temporaryBase === false) {
            throw new RuntimeException(__('errors.media_optimization_failed'));
        }

        $extension = strtolower(pathinfo($this->filePath, PATHINFO_EXTENSION));
        $sourcePath = $temporaryBase . ($extension !== '' ? '.' . $extension : '');
        $thumbnailPath = $temporaryBase . '-thumbnail' . ($extension !== '' ? '.' . $extension : '');

        try {
            if (!rename($temporaryBase, $sourcePath) || file_put_contents($sourcePath, $content) === false) {
                throw new RuntimeException(__('errors.media_optimization_failed'));
            }

            $processor = function_exists('app') && app()->has(ImageProcessor::class)
                ? app(ImageProcessor::class)
                : new ImageProcessor();
            if (!$processor->generateThumbnail($sourcePath, $thumbnailPath, 200, 200)) {
                throw new RuntimeException(__('errors.media_optimization_failed'));
            }
            if (!$processor->optimize($sourcePath)) {
                throw new RuntimeException(__('errors.media_optimization_failed'));
            }

            $variants = $processor->generateVariantSizes($sourcePath, dirname($sourcePath));

            $optimized = file_get_contents($sourcePath);
            $thumbnail = file_get_contents($thumbnailPath);
            if ($optimized === false || $thumbnail === false) {
                throw new RuntimeException(__('errors.media_optimization_failed'));
            }

            if (!$filesystem->put($this->filePath, $optimized) || !$filesystem->put($this->thumbnailStoragePath(), $thumbnail)) {
                throw new RuntimeException(__('errors.media_optimization_failed'));
            }

            foreach ($variants as $format => $formatVariants) {
                foreach ($formatVariants as $width => $variantPath) {
                    $variantContent = file_get_contents($variantPath);
                    if ($variantContent === false || !$filesystem->put($this->variantStoragePath((int)$width, (string)$format), $variantContent)) {
                        throw new RuntimeException(__('errors.media_optimization_failed'));
                    }
                    if (is_file($variantPath)) {
                        unlink($variantPath);
                    }
                }
            }
        } finally {
            if (is_file($temporaryBase)) {
                unlink($temporaryBase);
            }
            if (is_file($sourcePath)) {
                unlink($sourcePath);
            }
            if (is_file($thumbnailPath)) {
                unlink($thumbnailPath);
            }
        }
    }

    private function processLocalFile(): void
    {
        $processor = app(ImageProcessor::class);
        $extension = strtolower(pathinfo($this->filePath, PATHINFO_EXTENSION));
        $suffix = $extension !== '' ? '.' . $extension : '';
        $base = $extension !== '' ? substr($this->filePath, 0, -strlen($suffix)) : $this->filePath;
        $processor->optimize($this->filePath);
        $processor->generateThumbnail($this->filePath, $base . '_thumb' . $suffix, 200, 200);
        $processor->generateVariantSizes($this->filePath, dirname($this->filePath));
    }

    private function thumbnailStoragePath(): string
    {
        $extension = pathinfo($this->filePath, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.' . $extension : '';
        $base = $extension !== '' ? substr($this->filePath, 0, -strlen($suffix)) : $this->filePath;

        return $base . '_thumb' . $suffix;
    }

    private function variantStoragePath(int $width, string $format): string
    {
        $extension = pathinfo($this->filePath, PATHINFO_EXTENSION);
        $suffix = $extension !== '' ? '.' . $extension : '';
        $base = $extension !== '' ? substr($this->filePath, 0, -strlen($suffix)) : $this->filePath;

        return $base . '-' . $width . '.' . $format;
    }
}
