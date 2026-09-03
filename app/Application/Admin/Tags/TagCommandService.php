<?php

declare(strict_types=1);

namespace App\Application\Admin\Tags;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tag;

final class TagCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function createTag(string $name, string $color = '#3b82f6', bool $isActive = true): Tag
    {
        return $this->entities->transactional(function () use ($name, $color, $isActive): Tag {
            $tag = new Tag();
            $tag->name = $name;
            $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            $tag->color = $color;
            $tag->is_active = $isActive;

            $this->entities->persist($tag);
            $this->entities->flush();
            return $tag;
        });
    }

    public function updateTag(int $id, array $data): ?Tag
    {
        return $this->entities->transactional(function () use ($id, $data): ?Tag {
            $tag = $this->entities->find(Tag::class, $id);
            if (!$tag instanceof Tag) {
                return null;
            }

            if (!empty($data['name'])) {
                $tag->name = (string)$data['name'];
                $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $tag->name), '-'));
            }
            if (!empty($data['color'])) {
                $tag->color = (string)$data['color'];
            }
            if (array_key_exists('is_active', $data)) {
                $tag->is_active = !empty($data['is_active']);
            }

            $this->entities->persist($tag);
            $this->entities->flush();
            return $tag;
        });
    }

    public function deleteTag(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $tag = $this->entities->find(Tag::class, $id);
            if (!$tag instanceof Tag) {
                return false;
            }

            $this->entities->remove($tag);
            $this->entities->flush();
            return true;
        });
    }

    public function bulkAction(string $action, array $ids): int
    {
        return $this->entities->transactional(function () use ($action, $ids): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $tag = $this->entities->find(Tag::class, (int)$rawId);
                if (!$tag instanceof Tag) {
                    continue;
                }

                if ($action === 'activate') {
                    $tag->is_active = true;
                    $this->entities->persist($tag);
                    $count++;
                } elseif ($action === 'deactivate') {
                    $tag->is_active = false;
                    $this->entities->persist($tag);
                    $count++;
                } elseif ($action === 'trash' || $action === 'delete') {
                    $this->entities->remove($tag);
                    $count++;
                }
            }
            $this->entities->flush();
            return $count;
        });
    }
}
