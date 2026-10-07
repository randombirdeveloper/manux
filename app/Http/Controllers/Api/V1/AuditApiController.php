<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\AuditReaderInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Domain\Enums\SystemCapability;
use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AuditApiController extends ApiController
{
    private AuditReaderInterface $reader;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?AuditReaderInterface $reader = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->reader = $reader ?? app(AuditReaderInterface::class);
        $this->authorization = $authorization ?? (function_exists('app') && app()->has(PrincipalAuthorizationInterface::class) ? app(PrincipalAuthorizationInterface::class) : null);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);

        if ($this->authorization !== null) {
            $allowed = $this->authorization->hasCapability($userId, SystemCapability::ROOT, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::LOGS, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::MODERATION_VIEW_AUDIT, $tenantDbId)
                || $this->authorization->allows($userId, SystemCapability::ADMIN_ACCESS, $tenantDbId);

            if (!$allowed) {
                throw new ForbiddenException(__('errors.forbidden'));
            }
        }

        $logs = $this->reader->getLatestLogs(50);

        return $this->jsonResponse([
            'logs' => $logs,
        ]);
    }
}
