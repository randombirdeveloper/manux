<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Http\Controllers\Api;

use App\Domain\Enums\SystemCapability;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Modules\Migration\Application\Service\MigrationOrchestrator;
use Psr\Http\Message\ServerRequestInterface;

final class MigrationApiController extends ApiController
{
    public function __construct(
        private readonly MigrationOrchestrator $orchestrator,
        private readonly ?\App\Application\Contracts\PrincipalAuthorizationInterface $auth = null
    ) {
        parent::__construct();
    }

    private function assertAdmin(ServerRequestInterface $request): int
    {
        $userId = $this->authenticatedUserId($request);
        $tenantDbId = (int)($request->getAttribute('tenant_database_id') ?? 1);
        $isAdmin = false;

        if ($this->auth !== null) {
            $isAdmin = $this->auth->hasCapability($userId, SystemCapability::ROOT, $tenantDbId)
                || $this->auth->allows($userId, SystemCapability::MIGRATION_MANAGE, $tenantDbId)
                || $this->auth->allows($userId, SystemCapability::ADMIN_ACCESS, $tenantDbId);
        } elseif (function_exists('current_user_has_capability')) {
            $isAdmin = current_user_has_capability(SystemCapability::ROOT, $userId)
                || current_user_has_capability(SystemCapability::ADMIN_ACCESS, $userId);
        }

        if (!$isAdmin) {
            throw new ForbiddenException(__('errors.forbidden'));
        }

        return $userId;
    }

    public function analyze(ServerRequestInterface $request): Psr7Response
    {
        $this->assertAdmin($request);
        $body = (array)json_decode((string)$request->getBody(), true);
        $runUuid = (string)($body['run_uuid'] ?? '');

        try {
            $result = $this->orchestrator->analyze($runUuid);
            return $this->jsonResponse($result);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.analysis_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function createRun(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->assertAdmin($request);
        $body = (array)json_decode((string)$request->getBody(), true);

        $tenantId = (int)($body['tenant_id'] ?? 1);
        $platform = (string)($body['platform'] ?? 'mybb');
        $mode = (string)($body['mode'] ?? 'one_off');
        $connType = (string)($body['connection_type'] ?? 'direct_db');
        $sourceConfig = (array)($body['source_config'] ?? []);

        try {
            $run = $this->orchestrator->createRun($tenantId, $platform, $mode, $connType, $sourceConfig, $userId);
            return $this->jsonResponse(['run_uuid' => $run->run_uuid, 'status' => $run->status], 201);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.creation_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function saveSelection(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');
        $body = (array)json_decode((string)$request->getBody(), true);

        $features = (array)($body['features'] ?? []);
        $pluginMatches = (array)($body['plugin_matches'] ?? []);
        $themeSettings = (array)($body['theme_settings'] ?? []);

        try {
            $run = $this->orchestrator->saveSelection($runUuid, $features, $pluginMatches, $themeSettings);
            return $this->jsonResponse(['run_uuid' => $run->run_uuid, 'status' => $run->status]);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.selection_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function startRun(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');

        try {
            $success = $this->orchestrator->start($runUuid);
            return $this->jsonResponse(['success' => $success, 'status' => $this->orchestrator->getStatus($runUuid)]);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.execution_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function getStatus(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');

        try {
            $status = $this->orchestrator->getStatus($runUuid);
            return $this->jsonResponse($status);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.status_failed', 404, ['error' => $e->getMessage()]);
        }
    }

    public function validateRun(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');

        try {
            $report = $this->orchestrator->validate($runUuid);
            return $this->jsonResponse($report->toArray());
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.validation_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function cutover(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');

        try {
            $result = $this->orchestrator->cutover($runUuid);
            return $this->jsonResponse($result->toArray());
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.cutover_failed', 400, ['error' => $e->getMessage()]);
        }
    }

    public function rollback(ServerRequestInterface $request, array $args = []): Psr7Response
    {
        $this->assertAdmin($request);
        $runUuid = (string)($args['uuid'] ?? $request->getAttribute('uuid') ?? '');

        try {
            $success = $this->orchestrator->rollback($runUuid);
            return $this->jsonResponse(['success' => $success]);
        } catch (\Throwable $e) {
            return $this->jsonError('migration.errors.rollback_failed', 400, ['error' => $e->getMessage()]);
        }
    }
}
