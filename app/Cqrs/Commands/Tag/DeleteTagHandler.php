<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Tag;

use App\Cqrs\CommandHandlerInterface;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Exceptions\NotFoundException;

class DeleteTagHandler implements CommandHandlerInterface
{
    private TagRepositoryInterface $tags;

    public function __construct(?TagRepositoryInterface $tags = null)
    {
        $this->tags = $tags ?? app(TagRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof DeleteTagCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteTagCommand::class);
        }

        $tag = $this->tags->find($command->id);
        if ($tag === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $this->tags->delete($tag);

        return true;
    }
}
