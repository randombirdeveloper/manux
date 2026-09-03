<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;
use App\Events\Hook;

class CreatePostHandler implements CommandHandlerInterface
{
    private EntityStoreInterface $em;
    private Validator $validator;

    public function __construct(?EntityStoreInterface $em = null, ?Validator $validator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->validator = $validator ?? new Validator($this->em);
    }

    public function handle(object $command): Post
    {
        assert($command instanceof CreatePostCommand);

        $errors = $this->validator->validate([
            'content' => $command->content,
            'thread_id' => $command->thread_id,
        ], [
            'content' => 'required|min:2',
            'thread_id' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $thread = $this->em->find(Thread::class, $command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        if ($thread->is_locked) {
            throw new ForbiddenException(__('errors.thread_locked'));
        }

        $post = new Post();
        $post->thread_id = $command->thread_id;
        $post->user_id = $command->user_id;
        $post->content = $command->content;
        $post->created_at = date('Y-m-d H:i:s');
        $post->updated_at = date('Y-m-d H:i:s');

        $this->em->save($post);
        Hook::doAction('post.created', $post);

        return $post;
    }
}
