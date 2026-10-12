<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\RedirectResponse;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\TemplateEngine;
use Psr\Http\Message\ServerRequestInterface;

class DiscoveryWebController
{
    private TemplateEngine $view;
    private DiscoveryFeedQueryService $feedService;
    private ?UserRepositoryInterface $userRepository;
    private ?RoleRepositoryInterface $roleRepository;

    public function __construct(
        ?TemplateEngine $view = null,
        ?DiscoveryFeedQueryService $feedService = null,
        ?UserRepositoryInterface $userRepository = null,
        ?RoleRepositoryInterface $roleRepository = null
    ) {
        $this->view = $view ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
        $this->feedService = $feedService ?? (function_exists('app') && app()->has(DiscoveryFeedQueryService::class) ? app(DiscoveryFeedQueryService::class) : new DiscoveryFeedQueryService());
        $this->userRepository = $userRepository ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $this->roleRepository = $roleRepository ?? (function_exists('app') && app()->has(RoleRepositoryInterface::class) ? app(RoleRepositoryInterface::class) : null);
    }

    private function resolveUserRoleId(int $userId): int
    {
        if ($userId > 0) {
            $userRepo = $this->userRepository;
            if ($userRepo === null && function_exists('app')) {
                $container = app();
                if ($container->has(UserRepositoryInterface::class)) {
                    $userRepo = $container->get(UserRepositoryInterface::class);
                } elseif ($container->has(\App\Domain\Repositories\UserRepositoryInterface::class)) {
                    $userRepo = $container->get(\App\Domain\Repositories\UserRepositoryInterface::class);
                }
            }
            if ($userRepo !== null) {
                $user = $userRepo->find($userId);
                if ($user !== null) {
                    $roleId = is_object($user) ? ($user->role_id ?? ($user->roleId ?? 0)) : ($user['role_id'] ?? 0);
                    if ((int)$roleId > 0) {
                        return (int)$roleId;
                    }
                }
            }
            if (isset($_SESSION['user']['role_id']) && (int)$_SESSION['user']['role_id'] > 0) {
                return (int)$_SESSION['user']['role_id'];
            }
            if (isset($_SESSION['role_id']) && (int)$_SESSION['role_id'] > 0) {
                return (int)$_SESSION['role_id'];
            }
            return 4;
        }

        $roleRepo = $this->roleRepository;
        if ($roleRepo === null && function_exists('app') && app()->has(RoleRepositoryInterface::class)) {
            $roleRepo = app(RoleRepositoryInterface::class);
        }
        if ($roleRepo !== null) {
            $guest = $roleRepo->findByCode('guest') ?? $roleRepo->findOneBy(['name' => 'guest']);
            if ($guest !== null) {
                return (int)$guest->id;
            }
        }

        return 5;
    }

    private function feedOwnerId(ServerRequestInterface $request, int $userId): int
    {
        if ($userId > 0) {
            return $userId;
        }

        $cookieName = session_name();
        $cookies = $request->getCookieParams();
        $sessionKey = (string)session_id();
        if ($sessionKey === '' && $cookieName !== '' && isset($cookies[$cookieName])) {
            $sessionKey = (string)$cookies[$cookieName];
        }
        if ($sessionKey === '') {
            $server = $request->getServerParams();
            $sessionKey = $request->getHeaderLine('User-Agent') . '|' . (string)($server['REMOTE_ADDR'] ?? 'guest');
        }

        return -1 - (int)hexdec(substr(hash('sha256', $sessionKey), 0, 7));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $userId = (int)($request->getAttribute('auth_user_id') ?? ($request->getAttribute('user_id') ?? 0));
        $userId = $userId > 0 ? $userId : (int)(function_exists('current_user_id') ? (current_user_id() ?? 0) : 0);
        $userRoleId = $this->resolveUserRoleId($userId);

        if (!$this->feedService->checkAccess($userId, $userRoleId)) {
            if ($userId <= 0 && function_exists('route')) {
                $rawUri = (string)$request->getUri();
                $returnTarget = parse_url($rawUri, PHP_URL_PATH) ?: $rawUri;
                $queryPart = parse_url($rawUri, PHP_URL_QUERY);
                if (is_string($queryPart) && $queryPart !== '') {
                    $returnTarget .= '?' . $queryPart;
                }
                $loginUrl = route('login') . '?return_to=' . rawurlencode($returnTarget);
                $isHtmx = strtolower($request->getHeaderLine('HX-Request')) === 'true';
                if ($isHtmx) {
                    return new Psr7Response(200, [
                        'HX-Redirect' => $loginUrl,
                        'Content-Type' => 'text/html; charset=UTF-8',
                    ], '');
                }
                return new RedirectResponse($loginUrl);
            }
            $errorHtml = $this->view->render('errors/403', [
                'message' => function_exists('__') ? (string)__('feeds.unauthorized_view') : '',
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $errorHtml);
        }

        $query = $request->getQueryParams();
        $cursor = isset($query['cursor']) && is_string($query['cursor']) && $query['cursor'] !== '' ? $query['cursor'] : null;
        $sessionId = isset($query['session_id']) && is_string($query['session_id']) && $query['session_id'] !== '' ? $query['session_id'] : null;
        $source = isset($query['source']) && is_string($query['source']) ? $query['source'] : 'all';
        $sort = isset($query['sort']) && is_string($query['sort']) ? $query['sort'] : 'for_you';
        if (!in_array($source, ['all', 'forum', 'blog'], true)) {
            $source = 'all';
        }
        if (!in_array($sort, ['for_you', 'latest', 'popular'], true)) {
            $sort = 'for_you';
        }

        $feedData = $this->feedService->getFeed(
            $tenantId,
            $userId,
            $userRoleId,
            $cursor,
            20,
            $sessionId,
            $this->feedOwnerId($request, $userId),
            $source,
            $sort
        );

        $contextData = [
            'page_title' => function_exists('__') ? (string)__('feeds.discovery_feed_title') : '',
            'meta_description' => function_exists('__') ? (string)__('feeds.discovery_desc') : '',
            'feed_items' => $feedData['items'] ?? [],
            'next_cursor' => $feedData['next_cursor'] ?? null,
            'has_more' => $feedData['has_more'] ?? false,
            'session_id' => $feedData['session_id'] ?? '',
            'preference_version' => $feedData['preference_version'] ?? 1,
            'learn_from_behavior' => $feedData['learn_from_behavior'] ?? false,
            'source' => $source,
            'sort' => $sort,
            'tenant_id' => $tenantId,
            'feed_locale' => function_exists('current_locale') ? current_locale() : 'tr',
            'current_user_id' => $userId,
            'activeRoute' => 'discovery.index',
        ];

        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || strtolower($request->getHeaderLine('HX-History-Restore-Request')) === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true'
            || $isHistoryRestore;
        $isHtmx = ((bool)$request->getAttribute('is_htmx', false)
            || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $html = $isHtmx
            ? $this->view->render('discovery/index', $contextData, null)
            : $this->view->render('discovery/index', $contextData, 'layouts/main');

        return new Psr7Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'private, no-store',
        ], $html);
    }
}
