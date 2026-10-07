<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Thread;
use App\Exceptions\NotFoundException;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class LockThreadHandler implements CommandHandlerInterface
{
    private ThreadRepositoryInterface $threads;

    public function __construct(?ThreadRepositoryInterface $threads = null)
    {
        $this->threads = $threads ?? app(ThreadRepositoryInterface::class);
    }

    public function handle(object $command): Thread
    {
        if (!$command instanceof LockThreadCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . LockThreadCommand::class);
        }

        $thread = $this->threads->find($command->thread_id);
        if (!$thread instanceof Thread) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $thread->is_locked = true;
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->threads->save($thread);

        return $thread;
    }
}
