<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Exceptions\NotFoundException;

class DeleteThreadPrefixHandler implements CommandHandlerInterface
{
    private ThreadPrefixRepositoryInterface $prefixes;

    public function __construct(
        ?ThreadPrefixRepositoryInterface $prefixes = null
    ) {
        $this->prefixes = $prefixes ?? app(ThreadPrefixRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof DeleteThreadPrefixCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteThreadPrefixCommand::class);
        }

        $prefix = $this->prefixes->find($command->id);
        if (!$prefix instanceof ThreadPrefix) {
            throw new NotFoundException(__('admin.modules.prefixes.not_found'));
        }

        $this->prefixes->delete($prefix);

        return true;
    }
}
