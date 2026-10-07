<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Engagement\Application\Service\ClubService;
use InvalidArgumentException;

class ClubApiController extends ApiController
{
    private ClubService $service;

    public function __construct(?ClubService $service = null)
    {
        parent::__construct();
        $this->service = $service ?? app(ClubService::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $clubs = $this->service->listClubs($tenantId);

        return $this->jsonResponse($clubs);
    }

    public function propose(Psr7Request $request): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $body = $request->getParsedBody();
        $name = (string)($body['name'] ?? '');
        $slug = (string)($body['slug'] ?? '');
        $description = isset($body['description']) ? (string)$body['description'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        if (trim($name) === '' || trim($slug) === '') {
            return $this->jsonResponse(['error' => 'validation.required'], 422);
        }

        try {
            $club = $this->service->proposeClub($userId, $name, $slug, $description, $tenantId);
            return $this->jsonResponse($club, 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonResponse(['error' => $e->getMessage()], 422);
        }
    }

    public function join(Psr7Request $request, ?string $id = null): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $clubId = (int)($id ?? 0);
        $success = $this->service->joinClub($userId, $clubId);

        return $this->jsonResponse(['success' => $success]);
    }

    public function leave(Psr7Request $request, ?string $id = null): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $clubId = (int)($id ?? 0);
        $success = $this->service->leaveClub($userId, $clubId);

        return $this->jsonResponse(['success' => $success]);
    }

    public function review(Psr7Request $request, ?string $id = null): Psr7Response
    {
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        if ($userId <= 0 && function_exists('current_user_id')) {
            $userId = (int)(current_user_id() ?? 0);
        }

        if ($userId <= 0) {
            return $this->jsonResponse(['error' => __('auth.unauthorized')], 401);
        }

        $container = \App\Core\Container::getInstance();
        $auth = $container->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            ? $container->get(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
            : null;
        if ($auth === null) {
            return $this->jsonResponse(['error' => __('errors.forbidden')], 403);
        }
        $isSuper = $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT);
        if (!$isSuper && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS) && !$auth->allows($userId, \App\Domain\Enums\SystemCapability::CLUBS_REVIEW)) {
            return $this->jsonResponse(['error' => __('errors.forbidden')], 403);
        }

        $body = $request->getParsedBody();
        $proposalId = (int)($id ?? 0);
        $approve = !empty($body['approve']);
        $notes = isset($body['notes']) ? (string)$body['notes'] : null;

        $success = $this->service->reviewProposal($userId, $proposalId, $approve, $notes);

        return $this->jsonResponse(['success' => $success]);
    }
}
