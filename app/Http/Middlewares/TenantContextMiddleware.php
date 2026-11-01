<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RequestPrincipal;
use App\Core\Container;
use App\Domain\Entities\Tenant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\User;
use App\Domain\Enums\SystemCapability;
use App\Domain\Enums\TenantMembershipStatus;
use App\Domain\Enums\UserRole;
use App\Domain\Enums\UserStatus;
use App\Modules\IdentityAccess\Domain\Repository\TenantMembershipRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\TenantRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\UnauthorizedException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantIdentity;
use App\Tenancy\TenantResolver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TenantContextMiddleware implements MiddlewareInterface
{
    private TenantResolver $resolver;
    private ?UserRepositoryInterface $userRepo;
    private ?TenantRepositoryInterface $tenantRepo;
    private ?TenantMembershipRepositoryInterface $membershipRepo;
    private ?PrincipalAuthorizationInterface $authorization;

    public function __construct(
        ?TenantResolver $resolver = null,
        ?UserRepositoryInterface $userRepo = null,
        ?TenantRepositoryInterface $tenantRepo = null,
        ?TenantMembershipRepositoryInterface $membershipRepo = null,
        ?PrincipalAuthorizationInterface $authorization = null
    ) {
        $this->resolver = $resolver ?? new TenantResolver();
        $container = Container::getInstance();
        $this->userRepo = $userRepo ?? ($container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null);
        $this->tenantRepo = $tenantRepo ?? ($container->has(TenantRepositoryInterface::class) ? $container->get(TenantRepositoryInterface::class) : null);
        $this->membershipRepo = $membershipRepo ?? ($container->has(TenantMembershipRepositoryInterface::class) ? $container->get(TenantMembershipRepositoryInterface::class) : null);
        $this->authorization = $authorization ?? ($container->has(PrincipalAuthorizationInterface::class) ? $container->get(PrincipalAuthorizationInterface::class) : null);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {

        $existingTenantAttr = $request->getAttribute('tenant_id');
        if (is_string($existingTenantAttr) && $existingTenantAttr !== '') {
            $candidateSlug = $this->resolver->normalize($existingTenantAttr);
        } else {
            $candidateSlug = $request instanceof Psr7Request ? $this->resolver->resolve($request) : 'default';
        }

        $claims = (array)$request->getAttribute('auth_claims', []);

        if ($request instanceof Psr7Request) {
            $hostTenant = $this->resolver->resolveHostTenant($request);
            if (is_string($claims['tenant_id'] ?? null) && $claims['tenant_id'] !== '') {
                $claimedTenant = $this->resolver->normalize((string)$claims['tenant_id']);
                if ($hostTenant !== 'default' && $hostTenant !== $claimedTenant) {
                    return new Psr7Response(
                        403,
                        ['Content-Type' => 'application/json'],
                        (string)json_encode([
                            'success' => false,
                            'error' => 'tenant_context_mismatch',
                            'message' => 'Requested tenant does not match authorized credentials.',
                        ])
                    );
                }
                $candidateSlug = $claimedTenant;
            }
        }

        $tenantEntity = $this->resolveTenantEntity($candidateSlug);
        $tenantIdentity = $tenantEntity instanceof Tenant
            ? TenantIdentity::fromEntity($tenantEntity)
            : TenantIdentity::fromSlug($candidateSlug, $candidateSlug === 'default' ? 1 : 0, ucfirst($candidateSlug), true);

        $tenantDbId = $tenantIdentity->getId();
        $tenantSlug = $tenantIdentity->getSlug();

        $userId = $this->resolveUserId($request);
        $userEntity = null;
        $membershipEntity = null;
        $roleId = null;
        $isRoot = false;

        if ($userId > 0) {

            $userEntity = $this->findUser($userId);
            if ($userEntity === null || $userEntity->deleted_at !== null || $userEntity->getStatus() !== UserStatus::ACTIVE) {
                $this->clearActiveSession();
                return $this->unauthorizedResponse($request, 'Account is suspended, banned, or deactivated.');
            }

            $isRoot = ($userEntity->role_id > 0 && $this->authorization?->roleHasCapability((int)$userEntity->role_id, SystemCapability::ROOT))
                || ($this->authorization?->hasCapability($userId, SystemCapability::ROOT) ?? false);

            if (!$isRoot) {

                $membershipEntity = $this->findMembership($tenantDbId, $userId);
                if ($membershipEntity instanceof TenantMembership) {
                    if (!$membershipEntity->isActive() || $membershipEntity->role_id <= 0) {
                        return $this->forbiddenResponse($request, 'Access denied: Tenant membership is suspended, revoked, or inactive.');
                    }
                    $roleId = (int)$membershipEntity->role_id;
                } else {

                    if ($tenantSlug !== 'default' || $tenantDbId !== 1) {
                        return $this->forbiddenResponse($request, 'Access denied: No membership in requested tenant.');
                    }

                    $roleId = (int)$userEntity->role_id;
                }
            } else {
                $roleId = (int)$userEntity->role_id;
            }

            $tokenTenantId = $request->getAttribute('auth_token_tenant_id');
            if (is_numeric($tokenTenantId) && (int)$tokenTenantId > 0 && (int)$tokenTenantId !== $tenantDbId && !$isRoot) {
                return $this->forbiddenResponse($request, 'Access denied: Personal access token is not authorized for requested tenant.');
            }
        }

        $tokenId = $request->getAttribute('auth_token_id');
        $tokenScopes = (array)($request->getAttribute('auth_token_scopes') ?? []);
        $authMethod = is_numeric($tokenId) && (int)$tokenId > 0 ? 'pat' : ($request->getAttribute('auth_claims') !== null ? 'jwt' : ($userId > 0 ? 'session' : 'guest'));

        $principal = $userId > 0
            ? RequestPrincipal::authenticated(
                userId: $userId,
                authMethod: $authMethod,
                tenant: $tenantIdentity,
                roleId: $roleId,
                isRoot: $isRoot,
                tokenScopes: $tokenScopes,
                tokenId: is_numeric($tokenId) ? (int)$tokenId : null,
                user: $userEntity,
                membership: $membershipEntity
            )
            : RequestPrincipal::guest($tenantIdentity);

        TenantContext::setCurrentTenant($tenantSlug);
        $container = Container::getInstance();
        $container->instance('tenant_id', $tenantSlug);
        $container->instance('tenant_database_id', $tenantDbId);
        $container->instance(TenantIdentity::class, $tenantIdentity);
        $container->instance(RequestPrincipal::class, $principal);

        $resolvedRoleId = $userId > 0
            ? ($roleId ?? UserRole::MEMBER->value)
            : UserRole::GUEST->value;

        $enrichedRequest = $request
            ->withAttribute('tenant', $tenantIdentity)
            ->withAttribute('tenant_id', $tenantSlug)
            ->withAttribute('tenant_database_id', $tenantDbId)
            ->withAttribute('principal', $principal)
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('user_id', $userId)
            ->withAttribute('role_id', $resolvedRoleId);

        return $handler->handle($enrichedRequest);
    }

    private function resolveUserId(ServerRequestInterface $request): int
    {
        $id = $request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id');
        if (is_numeric($id) && (int)$id > 0) {
            return (int)$id;
        }

        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }

        $sessId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? $_SESSION['admin_user_id'] ?? null;
        if (is_numeric($sessId) && (int)$sessId > 0) {
            return (int)$sessId;
        }

        return 0;
    }

    private function findUser(int $userId): ?User
    {
        if ($this->userRepo !== null) {
            $user = $this->userRepo->find($userId);
            return $user instanceof User ? $user : null;
        }

        $container = Container::getInstance();
        if ($container->has(UserRepositoryInterface::class)) {
            $user = $container->get(UserRepositoryInterface::class)->find($userId);
            return $user instanceof User ? $user : null;
        }

        return null;
    }

    private function resolveTenantEntity(string $slug): ?Tenant
    {
        if ($this->tenantRepo !== null) {
            return $this->tenantRepo->findBySlug($slug);
        }

        $container = Container::getInstance();
        if ($container->has(TenantRepositoryInterface::class)) {
            return $container->get(TenantRepositoryInterface::class)->findBySlug($slug);
        }

        return null;
    }

    private function findMembership(int $tenantId, int $userId): ?TenantMembership
    {
        if ($this->membershipRepo !== null) {
            return $this->membershipRepo->findByTenantAndUser($tenantId, $userId);
        }

        $container = Container::getInstance();
        if ($container->has(TenantMembershipRepositoryInterface::class)) {
            return $container->get(TenantMembershipRepositoryInterface::class)->findByTenantAndUser($tenantId, $userId);
        }

        return null;
    }

    private function clearActiveSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION['user_id'], $_SESSION['user'], $_SESSION['admin_user_id']);
        }
    }

    private function unauthorizedResponse(ServerRequestInterface $request, string $message): ResponseInterface
    {
        $exception = new UnauthorizedException($message);
        $container = Container::getInstance();
        $exceptionHandler = $container->has(ExceptionHandler::class)
            ? $container->get(ExceptionHandler::class)
            : new ExceptionHandler();
        return $exceptionHandler->handle($exception, $request);
    }

    private function forbiddenResponse(ServerRequestInterface $request, string $message): ResponseInterface
    {
        $exception = new ForbiddenException($message);
        $container = Container::getInstance();
        $exceptionHandler = $container->has(ExceptionHandler::class)
            ? $container->get(ExceptionHandler::class)
            : new ExceptionHandler();
        return $exceptionHandler->handle($exception, $request);
    }
}
