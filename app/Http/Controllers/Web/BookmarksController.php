<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Repositories\BookmarkRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

final class BookmarksController
{
    private BookmarkRepositoryInterface $bookmarks;
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(
        ?BookmarkRepositoryInterface $bookmarks = null,
        ?TemplateEngine $view = null,
        ?Translator $translator = null
    ) {
        $this->bookmarks = $bookmarks ?? app(BookmarkRepositoryInterface::class);
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->resolveUserId();
        if ($userId <= 0) {
            $returnTo = urlencode((string)($request->getServerParams()['REQUEST_URI'] ?? route('bookmarks.index')));
            $loginUrl = route('login') . '?return_to=' . $returnTo;
            return redirect($loginUrl);
        }

        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $items = $this->bookmarks->findWithThreadsByUser($userId, $perPage, $offset);
        $total = $this->bookmarks->count(['user_id' => $userId]);
        $totalPages = max(1, (int)ceil($total / $perPage));

        $title = $this->translator->trans('theme.bookmarks.title');

        $html = $this->view->render('bookmarks/index', [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
            'title' => $title,
            'activeTab' => 'bookmarks',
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
