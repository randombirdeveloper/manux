<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Cqrs\CommandHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Exceptions\NotFoundException;

class BanUserHandler implements CommandHandlerInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function handle(object $command): User
    {
        assert($command instanceof BanUserCommand);

        $user = $this->em->find(User::class, $command->user_id);
        if (!$user instanceof User) {
            throw new NotFoundException(__('messages.not_found'));
        }

        $user->is_active = false;
        $this->em->save($user);

        return $user;
    }
}

