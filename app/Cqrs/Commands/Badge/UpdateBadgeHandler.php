<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Badge;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class UpdateBadgeHandler implements CommandHandlerInterface
{
    private BadgeRepositoryInterface $badges;
    private Validator $validator;

    public function __construct(?BadgeRepositoryInterface $badges = null, ?Validator $validator = null)
    {
        $this->badges = $badges ?? app(BadgeRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Badge
    {
        if (!$command instanceof UpdateBadgeCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateBadgeCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:2|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $badge = $this->badges->find($command->id);
        if ($badge === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $badge->name = $command->name;
        $badge->description = $command->description;
        $badge->icon = $command->icon;
        $badge->min_reputation = $command->minReputation;

        $this->badges->save($badge);

        return $badge;
    }
}
