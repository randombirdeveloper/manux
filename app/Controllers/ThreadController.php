<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class ThreadController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $id);
        if (!$thread) {
            return new Psr7Response(404, ['Content-Type' => 'text/html'], '<h1>404 Thread Not Found</h1>');
        }

        $posts = $this->em->findBy(Post::class, ['thread_id' => $id], ['id' => 'ASC']);

        $html = "<div class='thread-header'><h1>" . htmlspecialchars($thread->title) . "</h1></div>";
        $html .= "<div class='thread-content'><p>" . htmlspecialchars($thread->content) . "</p></div><hr>";
        $html .= "<h3>Replies (" . count($posts) . ")</h3>";
        foreach ($posts as $p) {
            $html .= "<div class='post-box'><p>" . htmlspecialchars($p->content) . "</p></div>";
        }

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
