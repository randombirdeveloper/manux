<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface ForumShellRepositoryInterface
{
    public function getActiveReleaseVersion(string $tenantId = 'default', string $theme = 'default'): int;

    public function findDraftDocumentsJson(string $tenantId, string $theme, int $userId): ?string;

    public function findActiveReleaseShellRevisionDataJson(string $tenantId, string $theme): ?string;

    public function findPageLayoutData(string $tenantId, string $theme, string $scope = 'shell'): ?string;
}
