<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\User;
use App\Exceptions\NotFoundException;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

class BanUserHandler implements CommandHandlerInterface
{
    private UserRepositoryInterface $users;

    public function __construct(?UserRepositoryInterface $users = null)
    {
        $this->users = $users ?? app(UserRepositoryInterface::class);
    }

    public function handle(object $command): User
    {
        if (!$command instanceof BanUserCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . BanUserCommand::class);
        }

        $user = $this->users->find($command->user_id);
        if (!$user instanceof User) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $user->is_active = false;
        $this->users->save($user);

        return $user;
    }
}
