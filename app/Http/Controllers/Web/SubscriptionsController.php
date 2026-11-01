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

        $rawItems = $this->subscriptions->findWithThreadsByUser($userId, $perPage, $offset);
        $total = $this->subscriptions->count(['user_id' => $userId]);
        $totalPages = max(1, (int)ceil($total / $perPage));

        $items = [];
        foreach ($rawItems as $item) {
            $tId = is_object($item) ? (int)($item->id ?? 0) : (int)($item['id'] ?? 0);
            $catId = is_object($item) ? (int)($item->category_id ?? 0) : (int)($item['category_id'] ?? 0);
            $author = is_object($item) ? (string)($item->author_username ?? __('components.forum.author')) : (string)($item['author_username'] ?? __('components.forum.author'));
            $cAt = is_object($item) ? (string)($item->created_at ?? '') : (string)($item['created_at'] ?? '');
            $lAt = is_object($item) ? (string)($item->last_active_at ?? $cAt) : (string)($item['last_active_at'] ?? $cAt);
            $items[] = [
                'threadId' => $tId,
                'threadTitle' => localized_value(is_object($item) ? ($item->title ?? '') : ($item['title'] ?? '')),
                'threadUrl' => function_exists('thread_url') ? thread_url($item) : '',
                'categoryName' => localized_value(is_object($item) ? ($item->category_name ?? '') : ($item['category_name'] ?? '')),
                'categoryUrl' => $catId > 0 && function_exists('route') ? route('categories.show', ['id' => $catId]) : '#',
                'authorName' => $author,
                'replyCount' => max(0, is_object($item) ? (int)($item->reply_count ?? 0) : (int)($item['reply_count'] ?? 0)),
                'views' => is_object($item) ? (int)($item->views ?? 0) : (int)($item['views'] ?? 0),
                'isLocked' => is_object($item) ? !empty($item->is_locked) : !empty($item['is_locked']),
                'isPinned' => is_object($item) ? !empty($item->is_pinned) : !empty($item['is_pinned']),
                'createdAt' => function_exists('format_localized_date') ? format_localized_date($cAt) : substr($cAt, 0, 10),
                'lastActiveAt' => function_exists('format_localized_date') ? format_localized_date($lAt) : substr($lAt, 0, 10),
                'lastPostAuthor' => is_object($item) ? (string)($item->last_post_author ?? $author) : (string)($item['last_post_author'] ?? $author),
            ];
        }

        $html = $this->view->render('subscriptions/index', [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'title' => $this->translator->trans('theme.subscriptions.title'),
            'activeTab' => 'subscriptions',
            'csrfToken' => function_exists('csrf_token') ? csrf_token() : '',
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
