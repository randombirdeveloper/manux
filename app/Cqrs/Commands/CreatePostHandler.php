<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreatePostHandler implements CommandHandlerInterface
{
    private EntityManager $em;
    private Validator $validator;

    public function __construct(?EntityManager $em = null, ?Validator $validator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->validator = $validator ?? new Validator($this->em);
    }

    public function handle(object $command): Post
    {
        /** @var CreatePostCommand $cmd */
        $cmd = $command;

        $errors = $this->validator->validate([
            'content' => $cmd->content,
            'thread_id' => $cmd->thread_id,
        ], [
            'content' => 'required|min:2',
            'thread_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $cmd->thread_id);
        if (!$thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        if ($thread->is_locked) {
            throw new ForbiddenException(__('error.thread_locked'));
        }

        $post = new Post();
        $post->thread_id = $cmd->thread_id;
        $post->user_id = $cmd->user_id;
        $post->content = $cmd->content;
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');

        $this->em->save($post);

        return $post;
    }
}
