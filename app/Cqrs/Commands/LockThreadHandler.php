<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;

class LockThreadHandler implements CommandHandlerInterface
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function handle(object $command): Thread
    {
        /** @var LockThreadCommand $cmd */
        $cmd = $command;

        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $cmd->thread_id);
        if (!$thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $thread;
    }
}
