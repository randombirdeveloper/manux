<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin\Controllers;

use App\Application\Contracts\LoginSecurityInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

final class SecuritySessionController extends ApiController
{
    public function __construct(private readonly LoginSecurityInterface $security)
    {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse(['sessions' => $this->security->sessions($this->authenticatedUserId($request))]);
    }

    public function revoke(Psr7Request $request, string $hash): Psr7Response
    {
        if (!$this->security->revokeSession($this->authenticatedUserId($request), $hash)) {
            return $this->jsonError(__('messages.not_found'), 404);
        }
        return $this->jsonResponse(['message' => __('messages.session_revoked')]);
    }
}
