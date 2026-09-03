<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface AttachmentRepositoryInterface
{
    public function findById(int $id): ?object;

    public function findByPost(int $postId): array;

    public function save(object $attachment): void;

    public function delete(object $attachment): void;
}
