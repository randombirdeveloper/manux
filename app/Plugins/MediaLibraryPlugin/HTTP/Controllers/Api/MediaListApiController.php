<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaListLikeService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use InvalidArgumentException;

class MediaListApiController
{
    public function __construct(
        private MediaListDiscoveryRepositoryInterface $discoveryRepo,
        private MediaListLikeService $likeService
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $params = $request->getQueryParams();
        $filters = MediaListDiscoveryFilters::fromArray($params);

        $paginated = $this->discoveryRepo->paginate($filters, $viewerId, $viewerRoleId, $tenantId);

        return $this->json([
            'data' => array_map(fn ($item) => $item->toArray(), $paginated->getItems()),
            'meta' => [
                'total' => $paginated->getTotal(),
                'page' => $paginated->getPage(),
                'per_page' => $paginated->getPerPage(),
                'last_page' => $paginated->getLastPage(),
            ],
            'filters' => $paginated->getFilters()->toArray(),
            'capabilities' => $paginated->getCapabilities(),
        ]);
    }

    public function like(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $kind = (string)($request->getAttribute('kind') ?? '');
        $id = (int)($request->getAttribute('id') ?? 0);
        $userId = (int)$user['id'];
        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        try {
            $result = $this->likeService->like($userId, $roleId, $kind, $id, $tenantId);
            return $this->json(['data' => $result]);
        } catch (InvalidArgumentException $e) {
            $status = $e->getMessage() === __('media.errors.unauthorized') ? 403 : 404;
            return $this->json(['error' => $e->getMessage()], $status);
        }
    }

    public function unlike(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized')], 401);
        }

        $kind = (string)($request->getAttribute('kind') ?? '');
        $id = (int)($request->getAttribute('id') ?? 0);
        $userId = (int)$user['id'];
        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        try {
            $result = $this->likeService->unlike($userId, $roleId, $kind, $id, $tenantId);
            return $this->json(['data' => $result]);
        } catch (InvalidArgumentException $e) {
            $status = $e->getMessage() === __('media.errors.unauthorized') ? 403 : 404;
            return $this->json(['error' => $e->getMessage()], $status);
        }
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
