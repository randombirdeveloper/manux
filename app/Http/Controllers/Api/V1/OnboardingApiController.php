<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\IdentityAccess\Application\Service\OnboardingService;

class OnboardingApiController extends ApiController
{
    private OnboardingService $service;

    public function __construct(?OnboardingService $service = null)
    {
        parent::__construct();
        $this->service = $service ?? app(OnboardingService::class);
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
        $progress = $this->service->getProgress($userId, $tenantId);

        return $this->jsonResponse($progress);
    }

    public function saveStep(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = $request->getParsedBody();
        $step = (int)($body['step'] ?? 1);

        $this->service->saveStep($userId, $step, is_array($body) ? $body : [], $tenantId);

        return $this->jsonResponse(['success' => true]);
    }

    public function skip(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $this->service->skip($userId, $tenantId);

        return $this->jsonResponse(['success' => true]);
    }
}
