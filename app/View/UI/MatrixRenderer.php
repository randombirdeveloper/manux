<?php

declare(strict_types=1);

namespace App\View\UI;

use App\Core\FileLoader;
use App\Modules\IdentityAccess\Application\Service\NodePermissionAnalyzerService;

final class MatrixRenderer
{
    public static function renderPermissionMatrix(
        string $roleKey,
        array $matrix,
        ?int $categoryId = null
    ): string {
        return trim(FileLoader::capture('theme.default.ui.permission_matrix', [
            'roleKey' => $roleKey,
            'categoryAttr' => $categoryId !== null ? (string)$categoryId : '0',
            'matrix' => $matrix,
            'states' => [
                NodePermissionAnalyzerService::STATE_ALLOW,
                NodePermissionAnalyzerService::STATE_INHERIT,
                NodePermissionAnalyzerService::STATE_NEVER,
            ],
        ]));
    }
}
