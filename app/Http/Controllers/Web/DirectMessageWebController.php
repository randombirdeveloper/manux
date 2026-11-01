<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class DirectMessageWebController
{
    private DirectMessageManagerInterface $dmManager;
    private TemplateEngine $view;
    private Translator $translator;
    private ?UserRepositoryInterface $users;

    public function __construct(
        ?DirectMessageManagerInterface $dmManager = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?UserRepositoryInterface $users = null
    ) {
        $this->dmManager = $dmManager ?? app(DirectMessageManagerInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->users = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class)
            ? app(UserRepositoryInterface::class)
            : null);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('messages.index')));
            $loginUrl = route('login') . '?return_to=' . $returnTo;
            return redirect($loginUrl);
        }

        $tenantId = $this->resolveTenantId($request);
        $conversations = $this->dmManager->getConversations($userId, 50, $tenantId);

        $params = $request->getQueryParams();
        $cId = max(0, (int)($params['c'] ?? 0));
        $targetUserId = max(0, (int)($params['user'] ?? ($params['to'] ?? 0)));
        $targetUser = null;

        if ($targetUserId > 0 && $cId <= 0) {
            foreach ($conversations as $conv) {
                if ((int)($conv['recipient']['id'] ?? 0) === $targetUserId) {
                    $cId = (int)$conv['id'];
                    break;
                }
            }

            if ($cId <= 0) {
                $targetUser = $this->resolveUserEntity($targetUserId);
            }
        }

        $activeConversation = null;
        $messages = [];

        if ($cId > 0) {
            foreach ($conversations as &$cItem) {
                if ((int)$cItem['id'] === $cId) {
                    $activeConversation = $cItem;
                    $cItem['unread_count'] = 0;
                    break;
                }
            }
            unset($cItem);

            $messages = $this->dmManager->getMessages($cId, $userId, 50, $tenantId);
            $this->dmManager->markAsRead($cId, $userId, $tenantId);
        }

        $totalUnread = array_reduce(
            $conversations,
            static fn (int $carry, array $item): int => $carry + (int)($item['unread_count'] ?? 0),
            0
        );

        $html = $this->view->render('messages/index', [
            'conversations' => $conversations,
            'activeConversationId' => $cId,
            'activeConversation' => $activeConversation,
            'messages' => $messages,
            'targetUserId' => $targetUserId,
            'targetUser' => $targetUser,
            'totalUnread' => $totalUnread,
            'currentUserId' => $userId,
            'title' => (string)__('messages.dm_title'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function resolveUserId(Psr7Request $request): int
    {
        $attrId = (int)$request->getAttribute('auth_user_id', 0);
        if ($attrId > 0) {
            return $attrId;
        }

        if (!empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        if (!empty($_SESSION['user']['id'])) {
            return (int)$_SESSION['user']['id'];
        }

        if (!empty($_SESSION['admin_user_id'])) {
            return (int)$_SESSION['admin_user_id'];
        }

        return (int)($request->getServerParams()['AUTH_USER_ID'] ?? 0);
    }

    private function resolveTenantId(Psr7Request $request): int
    {
        $attrTenant = (int)$request->getAttribute('tenant_id', 0);
        if ($attrTenant > 0) {
            return $attrTenant;
        }

        if (!empty($_SESSION['tenant_id'])) {
            return (int)$_SESSION['tenant_id'];
        }

        return 0;
    }

    private function resolveUserEntity(int $targetUserId): ?array
    {
        if ($this->users === null) {
            return null;
        }

        try {
            $user = $this->users->find($targetUserId);
            if ($user === null) {
                return null;
            }

            return [
                'id' => (int)$user->id,
                'username' => (string)$user->username,
                'avatar_url' => (string)($user->avatar_url ?? '/assets/avatars/default.png'),
            ];
        } catch (\Throwable) {
            return null;
        }
    }
}
