<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class SubscriptionsController
{
    private SubscriptionRepositoryInterface $subscriptions;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(
        ?SubscriptionRepositoryInterface $subscriptions = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null
    ) {
        $this->subscriptions = $subscriptions ?? app(SubscriptionRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('subscriptions.index')));
            $loginUrl = route('login') . '?return_to=' . $returnTo;
            return redirect($loginUrl);
        }

        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $items = $this->subscriptions->findWithThreadsByUser($userId, $perPage, $offset);
        $total = $this->subscriptions->count(['user_id' => $userId]);
        $totalPages = max(1, (int)ceil($total / $perPage));

        $title = $this->translator->trans('theme.subscriptions.title');

        $html = $this->view->render('subscriptions/index', [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'title' => $title,
            'activeTab' => 'subscriptions',
        ], 'layouts/profile');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function resolveUserId(): int
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        return (int)($_SESSION['user_id'] ?? 0);
    }
}
