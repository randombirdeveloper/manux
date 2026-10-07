<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class MaintenanceApiController extends ApiController
{
    public function __construct(
        private readonly MaintenanceManagerInterface $maintenanceManager
    ) {
    }

    public function status(Psr7Request $request): Psr7Response
    {
        $config = $this->maintenanceManager->getMaintenanceConfig();

        return $this->jsonResponse([
            'status' => $config['status'] ?? 'off',
            'title' => $config['title'] ?? '',
            'message' => $config['message'] ?? '',
            'start_at' => $config['start_at'] ?? null,
            'estimated_end_at' => $config['estimated_end_at'] ?? null,
            'server_time' => $config['server_time'] ?? date(\DateTimeImmutable::ATOM),
        ]);
    }

    public function bypass(Psr7Request $request): Psr7Response
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $serverParams = $request->getServerParams();
        $clientIp = (string)($serverParams['REMOTE_ADDR'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
        $isExempt = ($clientIp !== '' && $this->maintenanceManager->isIpAllowed($clientIp));

        if (!$isExempt) {
            $userId = (int)($request->getAttribute('auth_user_id') ?? ($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? 0));
            if ($userId > 0) {
                if (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
                    $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
                    $isExempt = $auth->allows($userId, \App\Domain\Enums\SystemCapability::ADMIN_ACCESS) || $auth->hasCapability($userId, \App\Domain\Enums\SystemCapability::ROOT);
                }
            }
        }

        if (!$isExempt) {
            return $this->jsonError('maintenance.api_error_503', 403);
        }

        $_SESSION['maintenance_bypass'] = true;

        $body = $request->getParsedBody();
        $remember = !empty($body['remember']);
        $cookieValue = $remember ? 'always' : 'session';
        $cookieExpire = $remember ? time() + 31536000 : 0;

        if (!headers_sent()) {
            setcookie('maintenance_bypass', $cookieValue, $cookieExpire, '/', '', false, false);
        }

        $cookieHeader = $remember
            ? 'maintenance_bypass=always; Path=/; Max-Age=31536000; SameSite=Lax'
            : 'maintenance_bypass=session; Path=/; SameSite=Lax';

        $response = $this->jsonResponse([
            'bypassed' => true,
            'remember' => $remember,
            'redirect' => '/',
        ]);

        return $response->withHeader('Set-Cookie', $cookieHeader);
    }
}
