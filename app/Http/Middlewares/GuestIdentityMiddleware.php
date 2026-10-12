<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Auth\GuestIdentityService;
use App\Auth\RbacEngine;
use App\Http\Psr7Response;
use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class GuestIdentityMiddleware implements MiddlewareInterface
{
    private string $requiredPermission;
    private GuestIdentityService $guestService;
    private RbacEngine $rbac;
    private Translator $translator;

    public function __construct(
        string $requiredPermission,
        ?GuestIdentityService $guestService = null,
        ?RbacEngine $rbac = null,
        ?Translator $translator = null
    ) {
        $this->requiredPermission = $requiredPermission;
        $this->guestService = $guestService ?? new GuestIdentityService();
        $this->rbac = $rbac ?? new RbacEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->resolveSessionUserId();

        if ($userId > 0) {
            return $handler->handle(
                $request->withAttribute('auth_user_id', $userId)
            );
        }

        $guestAllowed = $this->rbac->guestHasPermission($this->requiredPermission);

        if (!$guestAllowed) {
            return $this->buildLoginRedirect($request);
        }

        return $this->handleGuestWithNickname($request, $handler);
    }

    private function resolveSessionUserId(): int
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
            return 0;
        }

        return max(0, (int)$userId);
    }

    private function handleGuestWithNickname(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $method = strtoupper($request->getMethod());

        if ($method === 'POST' || $method === 'PUT' || $method === 'PATCH') {
            return $this->handleMutationRequest($request, $handler);
        }

        return $this->handleReadRequest($request, $handler);
    }

    private function handleMutationRequest(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $nickname = $this->guestService->resolveGuestNickname($body);

        if ($nickname === null) {
            return $this->nicknameRequiredResponse($request, $body);
        }

        $validation = $this->guestService->validateNickname($nickname);
        if (!$validation->isValid()) {
            return $this->nicknameValidationErrorResponse($request, $validation->getMessage() ?? '', $body);
        }

        $this->guestService->storeGuestNickname($nickname);

        return $handler->handle(
            $request->withAttribute('guest_nickname', $nickname)
                ->withAttribute('is_guest_access', true)
                ->withAttribute('auth_user_id', 0)
        );
    }

    private function handleReadRequest(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {
        $storedNickname = $this->guestService->getStoredNickname();

        return $handler->handle(
            $request->withAttribute('is_guest_access', true)
                ->withAttribute('guest_nickname', $storedNickname)
                ->withAttribute('guest_nickname_required', $storedNickname === null)
                ->withAttribute('auth_user_id', 0)
        );
    }

    private function nicknameRequiredResponse(ServerRequestInterface $request, array $body = []): ResponseInterface
    {
        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json')
            || strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';

        $message = $this->translator->trans('auth.guest_nickname_required');
        if ($isJson) {
            $payload = [
                'success' => false,
                'error' => $message,
                'code' => 'guest_nickname_required',
                'data' => [
                    'code' => 'guest_nickname_required',
                    'error' => $message,
                ],
            ];
            return new Psr7Response(422, [
                'Content-Type' => 'application/json; charset=utf-8',
            ], (string)json_encode($payload, JSON_UNESCAPED_UNICODE));
        }

        $redirectBack = $request->getHeaderLine('Referer') ?: (string)$request->getUri();
        if (session_status() === PHP_SESSION_ACTIVE || (!headers_sent() && session_start())) {
            $_SESSION['flash_error'] = $message;
            if (!empty($body)) {
                $_SESSION['old_input'] = $body;
            }
        }
        return new Psr7Response(302, ['Location' => $redirectBack], '');
    }

    private function nicknameValidationErrorResponse(ServerRequestInterface $request, string $message, array $body = []): ResponseInterface
    {
        $isJson = str_contains($request->getHeaderLine('Accept'), 'application/json')
            || str_contains($request->getHeaderLine('Content-Type'), 'application/json')
            || strtolower($request->getHeaderLine('X-Requested-With')) === 'xmlhttprequest';

        if ($isJson) {
            $payload = [
                'success' => false,
                'error' => $message,
                'code' => 'guest_nickname_invalid',
                'data' => [
                    'code' => 'guest_nickname_invalid',
                    'error' => $message,
                ],
            ];
            return new Psr7Response(422, [
                'Content-Type' => 'application/json; charset=utf-8',
            ], (string)json_encode($payload, JSON_UNESCAPED_UNICODE));
        }

        $redirectBack = $request->getHeaderLine('Referer') ?: (string)$request->getUri();
        if (session_status() === PHP_SESSION_ACTIVE || (!headers_sent() && session_start())) {
            $_SESSION['flash_error'] = $message;
            if (!empty($body)) {
                $_SESSION['old_input'] = $body;
            }
        }
        return new Psr7Response(302, ['Location' => $redirectBack], '');
    }

    private function buildLoginRedirect(ServerRequestInterface $request): ResponseInterface
    {
        $currentUrl = (string)$request->getUri();
        $loginUrl = route('login');
        $redirectTarget = $loginUrl . '?return_to=' . urlencode($currentUrl);

        $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
        if ($isHtmx) {
            return new Psr7Response(200, [
                'HX-Redirect' => $redirectTarget,
                'Content-Type' => 'text/html; charset=UTF-8',
            ], '');
        }

        return new Psr7Response(302, ['Location' => $redirectTarget], '');
    }
}
