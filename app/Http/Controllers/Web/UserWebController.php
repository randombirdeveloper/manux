<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\Components\Forum\ForumStatsComponent;
use App\View\TemplateEngine;

class UserWebController
{
    private UserRepositoryInterface $users;
    private ThreadRepositoryInterface $threads;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?ThreadRepositoryInterface $threads = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function profile(Psr7Request $request, string $username): Psr7Response
    {
        $user = $this->users->findByUsername($username);

        if (!$user && is_numeric($username)) {
            $user = $this->users->find((int)$username);
        }

        if (!$user instanceof User) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $threads = $this->threads->findByUser((int)$user->id, 10);
        $html = $this->view->render('user/profile', [
            'user' => $user,
            'threads' => $threads,
            'title' => $user->username,
            'forumStats' => ForumStatsComponent::getGlobalStats(),
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
