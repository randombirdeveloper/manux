<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\ThreadPrefix;
use App\Domain\Repositories\ThreadPrefixRepositoryInterface;
use App\Exceptions\EntityNotFoundException;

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
        assert($command instanceof DeleteThreadPrefixCommand);

        $prefix = $this->prefixes->find($command->id);
        if (!$prefix instanceof ThreadPrefix) {
            throw new EntityNotFoundException(__('admin.modules.prefixes.not_found'));
        }

        $this->prefixes->delete($prefix);

        return true;
    }
}
