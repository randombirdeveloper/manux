<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Settings;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Repositories\SettingsRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class UpdateSettingsHandler implements CommandHandlerInterface
{
    private SettingsRepositoryInterface $settings;
    private Validator $validator;

    public function __construct(?SettingsRepositoryInterface $settings = null, ?Validator $validator = null)
    {
        $this->settings = $settings ?? app(SettingsRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): bool
    {
        assert($command instanceof UpdateSettingsCommand);

        $errors = $this->validator->validate([
            'key' => $command->key,
        ], [
            'key' => 'required|min:1|max:255',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $this->settings->upsert($command->key, $command->value);

        return true;
    }
}
