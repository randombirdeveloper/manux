<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ForumLayoutRevision;
use App\Domain\ValueObjects\ForumLayoutMode;

interface ForumLayoutRevisionRepositoryInterface
{
    public function record(string $themeName, string $tenantId, ForumLayoutMode $mode, int $version, int $authorId = 0, ?string $note = null): ForumLayoutRevision;

    public function getRevisions(string $themeName, string $tenantId = 'default', int $limit = 20): array;

    public function getRevision(int $id): ?ForumLayoutRevision;
}
