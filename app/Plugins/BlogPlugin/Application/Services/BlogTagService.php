<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Entities\BlogTag;
use App\Plugins\BlogPlugin\Domain\Enums\BlogTagStyle;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;
use InvalidArgumentException;

class BlogTagService
{
    public function __construct(
        private readonly BlogTagRepositoryInterface $tagRepo,
        private readonly BlogSlugService $slugService
    ) {
    }

    public function getAll(string $tenantId = 'default'): array
    {
        return $this->tagRepo->all($tenantId);
    }

    public function getById(int $id): ?BlogTag
    {
        return $this->tagRepo->findById($id);
    }

    public function getBySlug(string $slug, string $tenantId = 'default'): ?BlogTag
    {
        return $this->tagRepo->findBySlug($slug, $tenantId);
    }

    public function createTag(array $data, string $tenantId = 'default'): BlogTag
    {
        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('blog.validation.tag_name_required');
        }

        $slug = !empty($data['slug']) ? $this->slugService->slugify((string)$data['slug']) : $this->slugService->slugify($name);
        $style = BlogTagStyle::from((string)($data['style'] ?? 'light'));
        $color = (string)($data['color'] ?? '#64748b');

        $now = date('Y-m-d H:i:s');
        $tag = new BlogTag(
            null,
            $tenantId,
            $name,
            $slug,
            $color,
            $style,
            $now,
            $now
        );

        $id = $this->tagRepo->save($tag);
        $tag->setId($id);

        return $tag;
    }

    public function updateTag(int $id, array $data, string $tenantId = 'default'): BlogTag
    {
        $tag = $this->tagRepo->findById($id);
        if ($tag === null || $tag->getTenantId() !== $tenantId) {
            throw new InvalidArgumentException('blog.errors.tag_not_found');
        }

        $name = trim((string)($data['name'] ?? $tag->getName()));
        $slug = !empty($data['slug']) ? $this->slugService->slugify((string)$data['slug']) : $tag->getSlug();
        $style = isset($data['style']) ? BlogTagStyle::from((string)$data['style']) : $tag->getStyle();
        $color = (string)($data['color'] ?? $tag->getColor());

        $tag->setName($name);
        $tag->setSlug($slug);
        $tag->setColor($color);
        $tag->setStyle($style);
        $tag->setUpdatedAt(date('Y-m-d H:i:s'));

        $this->tagRepo->update($tag);

        return $tag;
    }

    public function deleteTag(int $id): bool
    {
        return $this->tagRepo->delete($id);
    }

    public function parseAndSync(array|string $tagsInput, string $tenantId = 'default'): array
    {
        $tagNames = is_array($tagsInput) ? $tagsInput : array_map('trim', explode(',', $tagsInput));
        return $this->tagRepo->findOrCreateMultiple($tagNames, $tenantId);
    }
}
