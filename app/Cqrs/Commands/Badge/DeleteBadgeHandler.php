<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Cqrs\CommandHandlerInterface;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Exceptions\NotFoundException;

class DeleteBadgeHandler implements CommandHandlerInterface
{
    private BadgeRepositoryInterface $badges;

    public function __construct(?BadgeRepositoryInterface $badges = null)
    {
        $this->badges = $badges ?? app(BadgeRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof DeleteBadgeCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . DeleteBadgeCommand::class);
        }

        $badge = $this->badges->find($command->id);
        if ($badge === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $this->badges->delete($badge);

        return true;
    }
}
