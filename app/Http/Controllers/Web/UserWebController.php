<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class UserWebController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function profile(Psr7Request $request, string $username): Psr7Response
    {
        $users = $this->em->findBy(User::class, ['username' => $username]);
        $user = $users[0] ?? null;

        if (!$user && is_numeric($username)) {
            $user = $this->em->find(User::class, (int)$username);
        }

        if (!$user instanceof User) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $threads = $this->em->findBy(Thread::class, ['user_id' => $user->id], ['id' => 'DESC'], 10);
        $html = $this->view->render('user/profile', [
            'user' => $user,
            'threads' => $threads,
            'title' => $user->username,
        ], 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
