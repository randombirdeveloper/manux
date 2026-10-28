<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Core\Path;
use App\Domain\Entities\MediaPreset;
use App\Domain\Media\MediaPresetRepositoryInterface;
use App\Infrastructure\Persistence\DatabaseMediaPresetRepository;
use App\Storage\ImageProcessor;
use InvalidArgumentException;

final class MediaPresetService
{
    private MediaPresetRepositoryInterface $repository;
    private ImageProcessor $imageProcessor;

    public function __construct(
        ?MediaPresetRepositoryInterface $repository = null,
        ?ImageProcessor $imageProcessor = null
    ) {
        $this->repository = $repository ?? new DatabaseMediaPresetRepository();
        $this->imageProcessor = $imageProcessor ?? new ImageProcessor();
    }

    public function getAllAvatars(?string $gender = null, bool $activeOnly = true): array
    {
        $entities = $this->repository->getAvatars($gender, $activeOnly);
        $result = [];

        foreach ($entities as $entity) {
            $icon = match ($entity->category) {
                'female' => 'fa-venus',
                'male' => 'fa-mars',
                default => 'fa-genderless',
            };
            $url = $entity->image_path !== '' ? $entity->image_path : ('/assets/media/avatars/' . $entity->slug . '.webp');

            $result[$entity->slug] = [
                'id' => $entity->id,
                'slug' => $entity->slug,
                'name' => $entity->title,
                'title' => $entity->title,
                'gender' => $entity->category,
                'category' => $entity->category,
                'icon' => $icon,
                'url' => $url,
                'is_active' => (bool)$entity->is_active,
                'created_at' => $entity->created_at,
            ];
        }

        return $result;
    }

    public function getAllBanners(?string $category = null, bool $activeOnly = true): array
    {
        $entities = $this->repository->getBanners($category, $activeOnly);
        $result = [];

        foreach ($entities as $entity) {
            $url = $entity->image_path !== '' ? $entity->image_path : ('/assets/media/banners/' . $entity->slug . '.webp');

            $result[$entity->slug] = [
                'id' => $entity->id,
                'slug' => $entity->slug,
                'title' => $entity->title,
                'name' => $entity->title,
                'category' => $entity->category,
                'source' => $entity->category,
                'url' => $url,
                'is_active' => (bool)$entity->is_active,
                'created_at' => $entity->created_at,
            ];
        }

        return $result;
    }

    public function createAvatarPreset(string $name, string $gender, string $tempFilePath, ?string $customSlug = null): MediaPreset
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Name cannot be empty');
        }

        $validGenders = ['male', 'female', 'other'];
        $gender = strtolower(trim($gender));
        if (!in_array($gender, $validGenders, true)) {
            $gender = 'other';
        }

        $slug = $this->resolveSlug($name, $customSlug);

        $diskDir = Path::public('assets/media/avatars');
        if (!is_dir($diskDir)) {
            @mkdir($diskDir, 0755, true);
        }

        $targetFile = $diskDir . '/' . $slug . '.webp';
        $this->processAndSaveImage($tempFilePath, $targetFile, 256, 256);

        $preset = new MediaPreset();
        $preset->type = 'avatar';
        $preset->slug = $slug;
        $preset->title = $name;
        $preset->category = $gender;
        $preset->image_path = '/assets/media/avatars/' . $slug . '.webp';
        $preset->is_active = 1;

        $this->repository->save($preset);

        return $preset;
    }

    public function createBannerPreset(string $title, string $category, string $tempFilePath, ?string $customSlug = null): MediaPreset
    {
        $title = trim($title);
        if ($title === '') {
            throw new InvalidArgumentException('Title cannot be empty');
        }

        $validCategories = ['anime', 'manga', 'manhwa', 'donghua'];
        $category = strtolower(trim($category));
        if (!in_array($category, $validCategories, true)) {
            $category = 'anime';
        }

        $slug = $this->resolveSlug($title, $customSlug);

        $diskDir = Path::public('assets/media/banners');
        if (!is_dir($diskDir)) {
            @mkdir($diskDir, 0755, true);
        }

        $targetFile = $diskDir . '/' . $slug . '.webp';
        $this->processAndSaveImage($tempFilePath, $targetFile, 1200, 400);

        $preset = new MediaPreset();
        $preset->type = 'banner';
        $preset->slug = $slug;
        $preset->title = $title;
        $preset->category = $category;
        $preset->image_path = '/assets/media/banners/' . $slug . '.webp';
        $preset->is_active = 1;

        $this->repository->save($preset);

        return $preset;
    }

    public function deletePreset(int $id): bool
    {
        $preset = $this->repository->findById($id);
        if ($preset === null) {
            return false;
        }

        if ($preset->image_path !== '') {
            $filePath = Path::public(ltrim($preset->image_path, '/'));
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }

        return $this->repository->delete($id);
    }

    public function togglePreset(int $id): bool
    {
        return $this->repository->toggle($id);
    }

    public function findPreset(int $id): ?MediaPreset
    {
        return $this->repository->findById($id);
    }

    public function hasAvatar(string $slug): bool
    {
        $preset = $this->repository->findBySlug($slug);
        return $preset !== null && $preset->type === 'avatar' && (int)$preset->is_active === 1;
    }

    public function hasBanner(string $slug): bool
    {
        $preset = $this->repository->findBySlug($slug);
        return $preset !== null && $preset->type === 'banner' && (int)$preset->is_active === 1;
    }

    private function resolveSlug(string $name, ?string $customSlug): string
    {
        $base = $customSlug !== null && trim($customSlug) !== '' ? trim($customSlug) : $name;
        $slug = preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower($base, 'UTF-8'));
        $slug = trim((string)$slug, '_');

        if ($slug === '') {
            $slug = 'preset_' . bin2hex(random_bytes(4));
        }

        $candidate = $slug;
        $counter = 1;
        while ($this->repository->hasSlug($candidate)) {
            $candidate = $slug . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }

    private function processAndSaveImage(string $sourcePath, string $targetPath, int $width, int $height): void
    {
        if (!is_file($sourcePath)) {
            throw new InvalidArgumentException(__('validation.invalid_image'));
        }

        $raw = (string)file_get_contents($sourcePath);
        $imageInfo = @getimagesize($sourcePath);
        if ($raw === '' || $imageInfo === false) {
            throw new InvalidArgumentException(__('validation.invalid_image'));
        }

        $ext = match ($imageInfo['mime']) {
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'image/avif', 'image/heif' => 'avif',
            default => strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION)),
        };

        try {
            \App\Security\FileUploadSanitizer::inspectBinaryContent($raw, $ext);
        } catch (\Throwable) {
            throw new InvalidArgumentException(__('validation.invalid_image'));
        }

        $converted = $this->imageProcessor->convertToWebp($sourcePath, $targetPath, 88);
        if (!$converted) {
            throw new InvalidArgumentException(__('validation.invalid_image'));
        }
    }
}
