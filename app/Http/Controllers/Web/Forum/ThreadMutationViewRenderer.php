<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\View\TemplateEngine;

final class ThreadMutationViewRenderer
{
    public function __construct(
        private readonly TemplateEngine $view,
        private readonly Translator $translator,
        private readonly ?CategoryRepositoryInterface $categories,
        private readonly ?ThreadPrefixRepositoryInterface $prefixes,
        private readonly ThreadRepositoryInterface $threads
    ) {
    }

    public function renderStoreValidationFailure(
        Psr7Request $request,
        string $title,
        string $content,
        int $categoryId,
        ?int $prefixId
    ): Psr7Response {
        $categories = $this->categories?->findBy(['is_active' => 1]) ?? [];
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        $prefixes = $this->resolvePrefixes($categoryId, $roleId);

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $guestNickname = (string)$request->getAttribute('guest_nickname', '');
        if ($guestNickname === '' && !empty($body['guest_nickname'])) {
            $guestNickname = (string)$body['guest_nickname'];
        }

        $html = $this->view->render('threads/create', [
            'categories' => $categories,
            'prefixes' => $prefixes,
            'error' => $this->translator->trans('errors.validation_failed'),
            'title' => $this->translator->trans('messages.create_thread'),
            'oldTitle' => $title,
            'oldContent' => $content,
            'oldCategoryId' => $categoryId,
            'oldPrefixId' => $prefixId,
            'isGuest' => (bool)$request->getAttribute('is_guest_access', false),
            'guestNickname' => $guestNickname,
        ], 'layouts/main');
        return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function renderUpdateValidationFailure(
        Psr7Request $request,
        int $id,
        string $title,
        string $content,
        int $categoryId,
        ?int $prefixId
    ): Psr7Response {
        $categories = $this->categories?->findBy(['is_active' => 1]) ?? [];
        $roleId = (int)$request->getAttribute('auth_role_id', 0);
        $prefixes = $this->resolvePrefixes($categoryId, $roleId);
        $thread = $this->threads->find($id);
        if (!$thread instanceof Thread) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }
        $thread->title = $title;
        $thread->content = $content;
        $thread->category_id = $categoryId;
        $thread->prefix_id = $prefixId;
        $html = $this->view->render('threads/edit', [
            'thread' => $thread,
            'categories' => $categories,
            'prefixes' => $prefixes,
            'error' => $this->translator->trans('errors.validation_failed'),
            'title' => $this->translator->trans('admin.modules.topics.edit_topic'),
            'oldTitle' => $title,
            'oldContent' => $content,
            'oldCategoryId' => $categoryId,
            'oldPrefixId' => $prefixId,
        ], 'layouts/main');
        return new Psr7Response(400, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function resolvePrefixes(int $categoryId, int $roleId): array
    {
        if ($categoryId > 0 && $this->prefixes !== null) {
            return $this->prefixes->findForCategory($categoryId, $roleId > 0 ? $roleId : null);
        }
        return $this->prefixes?->findAll() ?? [];
    }
}
