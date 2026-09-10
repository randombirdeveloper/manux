<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Notifications\NotificationCommandService;
use App\Application\Notifications\NotificationQueryService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class NotificationCenterController
{
    public function __construct(
        private readonly NotificationQueryService $queryService,
        private readonly NotificationCommandService $commandService,
        private readonly TemplateEngine $view,
        private readonly Translator $translator
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'text/html'], __('errors.forbidden'));
        }

        $params = $request->getQueryParams();
        $filter = (string)($params['filter'] ?? 'all');
        $page = max(1, (int)($params['page'] ?? 1));

        $data = $this->queryService->getUserNotifications($userId, $filter, $page);

        $html = $this->view->render('notifications/index', [
            'notifications' => $data['items'],
            'total' => $data['total'],
            'unreadCount' => $data['unread_count'],
            'currentPage' => $data['page'],
            'perPage' => $data['per_page'],
            'filter' => $filter,
            'title' => $this->translator->trans('notifications.center.title'),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function markAllRead(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => __('errors.forbidden')]));
        }

        $count = $this->commandService->markAllRead($userId);

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => true,
            'affected' => $count,
            'message' => $this->translator->trans('notifications.all_marked_read'),
        ]));
    }

    public function markRead(Psr7Request $request, array $vars = []): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => __('errors.forbidden')]));
        }

        $id = (int)($vars['id'] ?? 0);
        $success = $this->commandService->markRead($userId, $id);

        return new Psr7Response($success ? 200 : 404, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => $success,
        ]));
    }

    private function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        return (int)($_SESSION['user_id'] ?? 0);
    }
}
