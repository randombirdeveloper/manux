<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadPrefix;
use App\Events\ThreadCreatedEvent;
use App\Exceptions\ValidationException;
use App\Validation\Validator;
use App\Events\Hook;

class CreateThreadHandler implements CommandHandlerInterface
{
    private EntityStoreInterface $em;
    private Validator $validator;
    private OutboxDispatcher $outbox;

    public function __construct(?EntityStoreInterface $em = null, ?Validator $validator = null, ?OutboxDispatcher $outbox = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->validator = $validator ?? new Validator($this->em);
        $this->outbox = $outbox ?? new OutboxDispatcher($this->em);
    }

    public function handle(object $command): Thread
    {
        assert($command instanceof CreateThreadCommand);

        $errors = $this->validator->validate([
            'title' => $command->title,
            'content' => $command->content,
            'category_id' => $command->category_id,
        ], [
            'title' => 'required|min:3|max:255',
            'content' => 'required|min:5',
            'category_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $thread = new Thread();
        $thread->category_id = $command->category_id;
        $thread->user_id = $command->user_id;
        $thread->title = $command->title;
        $thread->slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->title), '-')) . '-' . time();

        if ($command->prefix_id !== null && $command->prefix_id > 0) {
            $thread->prefix_id = $command->prefix_id;
            $prefix = $this->em->find(ThreadPrefix::class, $command->prefix_id);
            if ($prefix instanceof ThreadPrefix) {
                if (!empty($prefix->auto_lock)) {
                    $thread->is_locked = true;
                }
                if (!empty($prefix->auto_pin)) {
                    $thread->is_pinned = true;
                }
            }
        }

        $this->em->persist($thread);
        $this->em->flush();

        $threadId = (int)$thread->id;

        $post = new Post();
        $post->thread_id = $threadId;
        $post->user_id = $command->user_id;
        $post->content = $command->content;
        $this->em->persist($post);
        $this->em->flush();

        $event = new ThreadCreatedEvent();
        $event->thread_id = $threadId;
        $event->user_id = $command->user_id;
        $event->title = $thread->title;
        $event->slug = $thread->slug;

        $this->outbox->dispatch($event);
        Hook::doAction('thread.created', $event);

        return $thread;
    }
}
