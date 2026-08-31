<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;

class LockThreadHandler implements CommandHandlerInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function handle(object $command): Thread
    {
        assert($command instanceof LockThreadCommand);

        $thread = $this->em->find(Thread::class, $command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);

        return $thread;
    }
}

