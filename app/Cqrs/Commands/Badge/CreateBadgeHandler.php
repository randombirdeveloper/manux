<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Badge;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateBadgeHandler implements CommandHandlerInterface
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
        if (!$command instanceof CreateBadgeCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateBadgeCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
            'min_reputation' => $command->minReputation,
        ], [
            'name' => 'required|min:2|max:100',
            'min_reputation' => 'required',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $badge = new Badge();
        $badge->name = $command->name;
        $badge->description = $command->description;
        $badge->icon = $command->icon;
        $badge->min_reputation = $command->minReputation;

        $this->badges->save($badge);

        return $badge;
    }
}
