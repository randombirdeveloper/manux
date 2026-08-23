<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Events\ThreadCreatedEvent;
use App\Validation\Validator;

class CreateThreadHandler implements CommandHandlerInterface
{
    private EntityManager $em;
    private Validator $validator;
    private OutboxDispatcher $outbox;

    public function __construct(?EntityManager $em = null, ?Validator $validator = null, ?OutboxDispatcher $outbox = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->validator = $validator ?? new Validator($this->em);
        $this->outbox = $outbox ?? new OutboxDispatcher($this->em);
    }

    public function handle(object $command): Thread
    {
        /** @var CreateThreadCommand $cmd */
        $cmd = $command;

        // 1. Validation with localized i18n messages
        $errors = $this->validator->validate([
            'title' => $cmd->title,
            'content' => $cmd->content,
            'category_id' => $cmd->category_id,
        ], [
            'title' => 'required|min:3|max:255',
            'content' => 'required|min:5',
            'category_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new \InvalidArgumentException(json_encode($errors, JSON_UNESCAPED_UNICODE));
        }

        // 2. Persist Thread Entity
        $thread = new Thread();
        $thread->category_id = $cmd->category_id;
        $thread->user_id = $cmd->user_id;
        $thread->title = $cmd->title;
        $thread->slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $cmd->title), '-')) . '-' . time();
        $this->em->persist($thread);
        $this->em->flush();

        // 3. Persist Initial Post Entity
        $post = new Post();
        $post->thread_id = $thread->id;
        $post->user_id = $cmd->user_id;
        $post->content = $cmd->content;
        $this->em->persist($post);
        $this->em->flush();

        // 4. Dispatch Domain Event to Transactional Outbox
        $event = new ThreadCreatedEvent();
        $event->thread_id = $thread->id;
        $event->user_id = $cmd->user_id;
        $event->title = $thread->title;
        $event->slug = $thread->slug;

        $this->outbox->dispatch($event);

        return $thread;
    }
}
