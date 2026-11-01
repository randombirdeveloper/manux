<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Modules\IdentityAccess\Application\Service\UserSessionService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class UserSessionController
{
    public function __construct(
        private readonly UserSessionService $sessionService,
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

        $currentHash = hash('sha256', (string)session_id());
        $sessions = $this->sessionService->getActiveSessions($userId, $currentHash);

        $html = $this->view->render('user/sessions', [
            'sessions' => $sessions,
            'title' => $this->translator->trans('sessions.title'),
            'activeTab' => 'security',
        ], 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function destroy(Psr7Request $request, array $vars = []): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => __('errors.forbidden')]));
        }

        $sessionId = (int)($vars['id'] ?? 0);
        $success = $this->sessionService->revokeSession($userId, $sessionId);

        return new Psr7Response($success ? 200 : 404, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => $success,
            'message' => $this->translator->trans('sessions.revoked_success'),
        ]));
    }

    public function destroyOthers(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            return new Psr7Response(403, ['Content-Type' => 'application/json'], (string)json_encode(['error' => __('errors.forbidden')]));
        }

        $currentHash = hash('sha256', (string)session_id());
        $count = $this->sessionService->revokeOtherSessions($userId, $currentHash);

        return new Psr7Response(200, ['Content-Type' => 'application/json'], (string)json_encode([
            'success' => true,
            'revoked_count' => $count,
            'message' => $this->translator->trans('sessions.revoked_success'),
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
