<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Exceptions\NotFoundException;

class BanUserHandler implements CommandHandlerInterface
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function handle(object $command): User
    {
        /** @var BanUserCommand $cmd */
        $cmd = $command;

        /** @var User|null $user */
        $user = $this->em->find(User::class, $cmd->user_id);
        if (!$user) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $user->is_active = false;
        $this->em->save($user);

        return $user;
    }
}
