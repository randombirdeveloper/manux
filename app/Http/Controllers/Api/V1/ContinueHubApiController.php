<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Engagement\Application\Service\ContinueHubQueryService;

class ContinueHubApiController extends ApiController
{
    private ContinueHubQueryService $service;

    public function __construct(?ContinueHubQueryService $service = null)
    {
        parent::__construct();
        $this->service = $service ?? app(ContinueHubQueryService::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $data = $this->service->getContinueHubData($userId, $tenantId);

        return $this->jsonResponse($data);
    }
}
