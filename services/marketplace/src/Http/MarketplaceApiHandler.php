<?php

declare(strict_types=1);

namespace Marketplace\Http;

use PDO;
use Marketplace\Application\MarketplaceAuthService;
use Marketplace\Application\MarketplaceCatalogService;
use Throwable;

final class MarketplaceApiHandler
{
    public function __construct(
        private readonly MarketplaceAuthService $authService,
        private readonly MarketplaceCatalogService $catalogService
    ) {
    }

    public function handleRequest(string $method, string $path, array $headers, array $queryParams, ?array $body): array
    {
        $normalizedPath = rtrim(explode('?', $path)[0], '/');
        if ($normalizedPath === '') {
            $normalizedPath = '/';
        }

        try {
            if ($method === 'POST' && $normalizedPath === '/v1/auth/register') {
                return $this->handleRegister($body);
            }

            if ($method === 'POST' && $normalizedPath === '/v1/auth/login') {
                return $this->handleLogin($body);
            }

            if ($method === 'POST' && $normalizedPath === '/v1/tokens') {
                return $this->handleCreateToken($headers, $body);
            }

            if ($method === 'DELETE' && preg_match('#^/v1/tokens/([0-9]+)$#', $normalizedPath, $matches)) {
                return $this->handleRevokeToken($headers, (int)$matches[1]);
            }

            if ($method === 'GET' && $normalizedPath === '/v1/catalog/extensions') {
                $result = $this->catalogService->searchExtensions($queryParams);
                return ['status' => 200, 'body' => $result];
            }

            if ($method === 'GET' && preg_match('#^/v1/catalog/extensions/([a-z0-9_-]+)/versions$#', $normalizedPath, $matches)) {
                $result = $this->catalogService->getExtensionVersions($matches[1]);
                return ['status' => 200, 'body' => ['data' => $result]];
            }

            if ($method === 'GET' && preg_match('#^/v1/catalog/extensions/([a-z0-9_-]+)$#', $normalizedPath, $matches)) {
                $result = $this->catalogService->getExtension($matches[1]);
                if ($result === null) {
                    return [
                        'status' => 404,
                        'body' => ProblemDetails::create('Not Found', 404, "Extension '{$matches[1]}' was not found"),
                    ];
                }
                return ['status' => 200, 'body' => ['data' => $result]];
            }

            if ($method === 'GET' && preg_match('#^/v1/packages/([a-z0-9_-]+)/([0-9.]+)$#', $normalizedPath, $matches)) {
                $result = $this->catalogService->getPackage($matches[1], $matches[2]);
                if ($result === null) {
                    return [
                        'status' => 404,
                        'body' => ProblemDetails::create('Not Found', 404, "Package '{$matches[1]}' version '{$matches[2]}' was not found"),
                    ];
                }
                return ['status' => 200, 'body' => ['data' => $result]];
            }

            if ($method === 'GET' && $normalizedPath === '/v1/advisories') {
                $ext = (string)($queryParams['extension'] ?? '');
                $result = $this->catalogService->getAdvisories($ext !== '' ? $ext : null);
                return ['status' => 200, 'body' => ['data' => $result]];
            }

            if ($method === 'POST' && $normalizedPath === '/v1/publisher/extensions') {
                return $this->handleRegisterExtension($headers, $body);
            }

            if ($method === 'POST' && preg_match('#^/v1/moderation/submissions/([0-9]+)/approve$#', $normalizedPath, $matches)) {
                return $this->handleApproveSubmission($headers, (int)$matches[1]);
            }

            if ($method === 'POST' && preg_match('#^/v1/moderation/submissions/([0-9]+)/reject$#', $normalizedPath, $matches)) {
                return $this->handleRejectSubmission($headers, (int)$matches[1], $body);
            }

            if ($method === 'POST' && preg_match('#^/v1/moderation/versions/([0-9]+)/yank$#', $normalizedPath, $matches)) {
                return $this->handleYankVersion($headers, (int)$matches[1], $body);
            }

            return [
                'status' => 404,
                'body' => ProblemDetails::create('Not Found', 404, "Route '{$method} {$path}' not found"),
            ];
        } catch (\PDOException $e) {
            return [
                'status' => 500,
                'body' => ProblemDetails::create('Internal Server Error', 500, 'A database error occurred while processing the request.'),
            ];
        } catch (Throwable $e) {
            return [
                'status' => 400,
                'body' => ProblemDetails::create('Bad Request', 400, $e->getMessage()),
            ];
        }
    }

    private function handleRegister(?array $body): array
    {
        $email = (string)($body['email'] ?? '');
        $username = (string)($body['username'] ?? '');
        $password = (string)($body['password'] ?? '');

        $result = $this->authService->register($email, $username, $password);
        return ['status' => 201, 'body' => ['data' => $result]];
    }

    private function handleLogin(?array $body): array
    {
        $identifier = (string)($body['username'] ?? $body['email'] ?? '');
        $password = (string)($body['password'] ?? '');

        $result = $this->authService->login($identifier, $password);
        if ($result === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Invalid credentials'),
            ];
        }

        return ['status' => 200, 'body' => ['data' => $result]];
    }

    private function handleCreateToken(array $headers, ?array $body): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Valid authorization token required'),
            ];
        }

        $name = (string)($body['name'] ?? 'API Token');
        $requestedScopes = array_values(array_filter(array_map('strval', (array)($body['scopes'] ?? ['catalog:read']))));
        $callerScopes = (array)($user['scopes'] ?? []);
        $callerHasWildcard = in_array('*', $callerScopes, true);
        $allowedBaseScopes = ['catalog:read', 'extension:submit', 'extension:publish'];

        foreach ($requestedScopes as $scope) {
            if ($callerHasWildcard) {
                continue;
            }
            if (!in_array($scope, $callerScopes, true) && !in_array($scope, $allowedBaseScopes, true)) {
                return [
                    'status' => 403,
                    'body' => ProblemDetails::create('Forbidden', 403, "Insufficient privileges to grant scope '{$scope}'"),
                ];
            }
        }
        $scopes = $requestedScopes !== [] ? $requestedScopes : ['catalog:read'];
        $ttl = isset($body['ttl_seconds']) ? (int)$body['ttl_seconds'] : null;

        $token = $this->authService->createToken($user['user_id'], $user['publisher_id'], $name, $scopes, $ttl);
        return ['status' => 201, 'body' => ['data' => $token]];
    }

    private function handleRevokeToken(array $headers, int $tokenId): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Valid authorization token required'),
            ];
        }

        $success = $this->authService->revokeToken($tokenId, $user['user_id']);
        if (!$success) {
            return [
                'status' => 404,
                'body' => ProblemDetails::create('Not Found', 404, 'Token not found or already revoked'),
            ];
        }

        return ['status' => 200, 'body' => ['status' => 'revoked']];
    }

    private function handleRegisterExtension(array $headers, ?array $body): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null || $user['publisher_id'] === null) {
            return [
                'status' => 403,
                'body' => ProblemDetails::create('Forbidden', 403, 'Publisher organization required to register extensions'),
            ];
        }

        $result = $this->catalogService->registerExtension($user['publisher_id'], (array)$body);
        return ['status' => 201, 'body' => ['data' => $result]];
    }

    private function handleApproveSubmission(array $headers, int $submissionId): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Moderator authentication required'),
            ];
        }
        if (!$this->isModerator($user)) {
            return [
                'status' => 403,
                'body' => ProblemDetails::create('Forbidden', 403, 'Moderator permission required'),
            ];
        }

        $result = $this->catalogService->approveSubmission($submissionId, $user['user_id']);
        return ['status' => 200, 'body' => ['data' => $result]];
    }

    private function handleRejectSubmission(array $headers, int $submissionId, ?array $body): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Moderator authentication required'),
            ];
        }
        if (!$this->isModerator($user)) {
            return [
                'status' => 403,
                'body' => ProblemDetails::create('Forbidden', 403, 'Moderator permission required'),
            ];
        }

        $reason = (string)($body['reason'] ?? 'Rejected during review');
        $result = $this->catalogService->rejectSubmission($submissionId, $user['user_id'], $reason);
        return ['status' => 200, 'body' => ['data' => $result]];
    }

    private function handleYankVersion(array $headers, int $versionId, ?array $body): array
    {
        $user = $this->authenticateUser($headers);
        if ($user === null) {
            return [
                'status' => 401,
                'body' => ProblemDetails::create('Unauthorized', 401, 'Moderator authentication required'),
            ];
        }
        if (!$this->isModerator($user)) {
            return [
                'status' => 403,
                'body' => ProblemDetails::create('Forbidden', 403, 'Moderator permission required'),
            ];
        }

        $reason = (string)($body['reason'] ?? 'Security advisory or critical regression');
        $result = $this->catalogService->yankVersion($versionId, $user['user_id'], $reason);
        return ['status' => 200, 'body' => ['data' => $result]];
    }

    private function isModerator(array $user): bool
    {
        $scopes = (array)($user['scopes'] ?? []);
        return in_array('moderation:write', $scopes, true) || in_array('*', $scopes, true);
    }

    private function authenticateUser(array $headers): ?array
    {
        $authHeader = $headers['authorization'] ?? $headers['Authorization'] ?? '';
        if (!str_starts_with($authHeader, 'Bearer ')) {
            return null;
        }

        $token = substr($authHeader, 7);
        return $this->authService->verifyToken($token);
    }
}
