<?php

declare(strict_types=1);

namespace App\Application\Admin\Tags;

use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class TagCommandService
{
    public function __construct(
        private readonly TagRepositoryInterface $tags,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function createTag(string $name, string $color = '#3b82f6', bool $isActive = true): Tag
    {
        return $this->transactional(function () use ($name, $color, $isActive): Tag {
            $tag = new Tag();
            $tag->name = $name;
            $tag->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));
            $tag->color = $color;
            $tag->is_active = $isActive;

            $this->tags->save($tag);
            return $tag;
        });
    }

    public function updateTag(int $id, array $data): ?Tag
    {
        return $this->transactional(function () use ($id, $data): ?Tag {
            $tag = $this->tags->find($id);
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

            $this->tags->save($tag);
            return $tag;
        });
    }

    public function deleteTag(int $id): bool
    {
        return $this->transactional(function () use ($id): bool {
            $tag = $this->tags->find($id);
            if (!$tag instanceof Tag) {
                return false;
            }

            $this->tags->delete($tag);
            return true;
        });
    }

    public function bulkAction(string $action, array $ids): int
    {
        return $this->transactional(function () use ($action, $ids): int {
            $count = 0;
            foreach ($ids as $rawId) {
                $tag = $this->tags->find((int)$rawId);
                if (!$tag instanceof Tag) {
                    continue;
                }

                if ($action === 'activate') {
                    $tag->is_active = true;
                    $this->tags->save($tag);
                    $count++;
                } elseif ($action === 'deactivate') {
                    $tag->is_active = false;
                    $this->tags->save($tag);
                    $count++;
                } elseif ($action === 'trash' || $action === 'delete') {
                    $this->tags->delete($tag);
                    $count++;
                }
            }
            return $count;
        });
    }

    private function transactional(callable $callback): mixed
    {
        if ($this->transactionManager !== null) {
            return $this->transactionManager->transactional($callback);
        }
        return $callback();
    }
}
