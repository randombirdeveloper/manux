<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Modules\Messaging\Application\Service\NotificationCommandService;
use App\Modules\Messaging\Application\Service\NotificationQueryService;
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
            $html = $this->view->render('errors/403', [
                'pageTitle' => $this->translator->trans('errors.forbidden'),
                'message' => $this->translator->trans('auth.forbidden'),
            ]);
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $html);
        }

        $params = $request->getQueryParams();
        $filter = (string)($params['filter'] ?? 'all');
        $page = max(1, (int)($params['page'] ?? 1));

        $data = $this->queryService->getUserNotifications($userId, $filter, $page);
        $items = (array)($data['items'] ?? []);
        if (!empty($items) && class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            foreach ($items as &$notif) {
                $rawPayload = is_object($notif) ? ($notif->data ?? '') : ($notif['data'] ?? '');
                $payload = is_array($rawPayload) ? $rawPayload : (json_decode((string)$rawPayload, true) ?: []);
                $tId = (int)($payload['thread_id'] ?? 0);
                if ($tId > 0 && !$contentAccess->canAccessThread($userId, $tId)) {
                    if (isset($payload['message'])) {
                        $payload['message'] = function_exists('__') ? (string)__('adult_content.content_hidden') : 'Adult content (+18)';
                    }
                    if (isset($payload['excerpt'])) {
                        $payload['excerpt'] = function_exists('__') ? (string)__('adult_content.content_hidden') : 'Adult content (+18)';
                    }
                    if (is_object($notif)) {
                        $notif->data = is_array($rawPayload) ? $payload : (string)json_encode($payload);
                    } else {
                        $notif['data'] = is_array($rawPayload) ? $payload : (string)json_encode($payload);
                    }
                }
            }
            unset($notif);
        }

        $html = $this->view->render('notifications/index', [
            'notifications' => $items,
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
