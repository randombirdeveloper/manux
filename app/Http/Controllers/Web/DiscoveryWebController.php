<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\TemplateEngine;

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
        if ($userId > 0 && $this->userRepository !== null) {
            $user = $this->userRepository->find($userId);
            if ($user !== null && (int)$user->role_id > 0) {
                return (int)$user->role_id;
            }
        }

        if ($this->roleRepository !== null) {
            $guest = $this->roleRepository->findByCode('guest') ?? $this->roleRepository->findOneBy(['name' => 'guest']);
            if ($guest !== null) {
                return (int)$guest->id;
            }
        }

        return 5;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $userId = (int)($request->getAttribute('auth_user_id', 0));
        if ($userId <= 0 && isset($GLOBALS['_SESSION']['user_id']) && (int)$GLOBALS['_SESSION']['user_id'] > 0) {
            $userId = (int)$GLOBALS['_SESSION']['user_id'];
        }
        $userRoleId = $this->resolveUserRoleId($userId);

        if (!$this->feedService->checkAccess($userId, $userRoleId)) {
            $errorHtml = $this->view->render('errors/403', [
                'message' => function_exists('__') ? (string)__('feeds.unauthorized_view', [], 'Keşif akışını görüntüleme yetkiniz bulunmamaktadır.') : 'Keşif akışını görüntüleme yetkiniz bulunmamaktadır.',
            ], 'layouts/main');
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $errorHtml);
        }

        
        $feedData = $this->feedService->getFeed($tenantId, $userId, $userRoleId, null, 20);

        $contextData = [
            'page_title' => function_exists('__') ? (string)__('feeds.discovery_feed_title', [], 'Keşif Akışı') : 'Keşif Akışı',
            'meta_description' => function_exists('__') ? (string)__('feeds.discovery_desc', [], 'Topluluktan sizin için seçilmiş konular, tartışmalar ve keşif akışı.') : 'Topluluktan sizin için seçilmiş konular, tartışmalar ve keşif akışı.',
            'feed_items' => $feedData['items'] ?? [],
            'next_cursor' => $feedData['next_cursor'] ?? null,
            'has_more' => $feedData['has_more'] ?? false,
            'session_id' => $feedData['session_id'] ?? '',
            'current_user_id' => $userId,
            'activeRoute' => 'discovery.index',
        ];

        $isBoosted = (bool)$request->getAttribute('is_boosted', false)
            || strtolower($request->getHeaderLine('HX-Boosted')) === 'true';
        $isHtmx = ((bool)$request->getAttribute('is_htmx', false)
            || strtolower($request->getHeaderLine('HX-Request')) === 'true') && !$isBoosted;

        $html = $isHtmx
            ? $this->view->render('discovery/index', $contextData, null)
            : $this->view->render('discovery/index', $contextData, 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }
}
