<?php

declare(strict_types=1);

namespace App\Application\Admin\Badges;

use App\Domain\Entities\Badge;
use App\Exceptions\ValidationException;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;
use App\Validation\Validator;

final class BadgeCommandService
{
    public function __construct(
        private readonly BadgeRepositoryInterface $badges,
        private readonly Validator $validator,
        private readonly ?TransactionManagerInterface $transactionManager = null
    ) {
    }

    public function create(BadgeWriteData $data): Badge
    {
        $this->validate($data);

        $badge = new Badge();
        $this->apply($badge, $data);
        $this->badges->save($badge);
        return $badge;
    }

    public function update(int $badgeId, BadgeWriteData $data): ?Badge
    {
        $this->validate($data);

        $badge = $this->badges->find($badgeId);
        if (!$badge instanceof Badge) {
            return null;
        }

        $this->apply($badge, $data);
        $this->badges->save($badge);
        return $badge;
    }

    public function delete(int $badgeId): bool
    {
        $badge = $this->badges->find($badgeId);
        if (!$badge instanceof Badge) {
            return false;
        }

        $this->badges->delete($badge);
        return true;
    }

    public function bulk(string $action, array $badgeIds): void
    {
        if (!in_array($action, ['activate', 'deactivate', 'trash', 'delete'], true)) {
            return;
        }

        $callback = function () use ($action, $badgeIds): void {
            foreach (array_unique(array_map('intval', $badgeIds)) as $badgeId) {
                $badge = $this->badges->find($badgeId);
                if (!$badge instanceof Badge) {
                    continue;
                }

                if ($action === 'activate' || $action === 'deactivate') {
                    $badge->is_active = $action === 'activate';
                    $this->badges->save($badge);
                    continue;
                }

                $this->badges->delete($badge);
            }
        };

        if ($this->transactionManager !== null) {
            $this->transactionManager->transactional($callback);
        } else {
            $callback();
        }
    }

    private function validate(BadgeWriteData $data): void
    {
        $errors = $this->validator->validate(
            ['name' => $data->name, 'min_reputation' => $data->minimumReputation],
            ['name' => 'required|min:2|max:100', 'min_reputation' => 'required']
        );

        if ($errors === []) {
            return;
        }

        $firstMessages = reset($errors);
        $message = is_array($firstMessages) ? (string)reset($firstMessages) : '';
        throw new ValidationException($errors, $message);
    }

    private function apply(Badge $badge, BadgeWriteData $data): void
    {
        $badge->name = $data->name;
        $badge->description = $data->description;
        $badge->icon = $data->icon;
        $badge->min_reputation = max(0, $data->minimumReputation);
        $badge->is_active = $data->active;
    }
}
