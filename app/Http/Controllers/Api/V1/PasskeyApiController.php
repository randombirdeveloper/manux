<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Auth\JwtManager;
use App\Auth\WebAuthn\PasskeyService;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class PasskeyApiController extends ApiController
{
    private PasskeyService $passkeyService;

    public function __construct(?PasskeyService $passkeyService = null, ?JwtManager $jwtManager = null)
    {
        parent::__construct(null, $jwtManager ?? (function_exists('app') && app()->has(JwtManager::class) ? app(JwtManager::class) : null));
        $this->passkeyService = $passkeyService ?? app(PasskeyService::class);
    }

    public function registerOptions(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $username = (string)($request->getAttribute('auth_username') ?? 'user_' . $userId);

        $options = $this->passkeyService->generateRegisterOptions($userId, $username, $username, $tenantId);
        return $this->jsonResponse($options);
    }

    public function registerVerify(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $credentialId = trim((string)($body['credential_id'] ?? ''));
        $publicKey = trim((string)($body['public_key'] ?? ''));
        $challenge = trim((string)($body['challenge'] ?? ''));
        $deviceName = trim((string)($body['device_name'] ?? 'Security Key'));

        if ($credentialId === '' || $publicKey === '' || $challenge === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $result = $this->passkeyService->verifyAndSaveCredential($userId, $credentialId, $publicKey, $challenge, $deviceName, $tenantId);
            return $this->jsonResponse($result);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    public function loginOptions(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $userId = $this->currentUserId($request);

        $options = $this->passkeyService->generateLoginOptions($userId > 0 ? $userId : null, $tenantId);
        return $this->jsonResponse($options);
    }

    public function loginVerify(ServerRequestInterface $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = (array)$request->getParsedBody();

        $credentialId = trim((string)($body['credential_id'] ?? ''));
        $challenge = trim((string)($body['challenge'] ?? ''));

        if ($credentialId === '' || $challenge === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $result = $this->passkeyService->verifyLoginAssertion($credentialId, $challenge, $tenantId);

            $token = null;
            if ($this->jwtManager !== null) {
                $token = $this->jwtManager->generateToken($result['user_id']);
            }

            return $this->jsonResponse([
                'success' => true,
                'user_id' => $result['user_id'],
                'token' => $token,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 400);
        }
    }

    public function list(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $passkeys = $this->passkeyService->getUserPasskeys($userId, $tenantId);
        return $this->jsonResponse([
            'passkeys' => $passkeys,
        ]);
    }

    public function delete(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $passkeyId = (int)($request->getAttribute('id') ?? 0);

        if ($passkeyId <= 0) {
            $body = (array)$request->getParsedBody();
            $passkeyId = (int)($body['id'] ?? 0);
        }

        if ($passkeyId <= 0) {
            return $this->jsonError('validation.required', 422);
        }

        $deleted = $this->passkeyService->deletePasskey($userId, $passkeyId, $tenantId);
        if (!$deleted) {
            return $this->jsonError('errors.not_found', 404);
        }

        return $this->jsonResponse([
            'message' => 'auth.passkey.deleted_success',
        ]);
    }
}
