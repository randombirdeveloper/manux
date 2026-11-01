<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateThreadPrefixHandler implements CommandHandlerInterface
{
    private ThreadPrefixRepositoryInterface $prefixes;
    private Validator $validator;

    public function __construct(
        ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?Validator $validator = null
    ) {
        $this->prefixes = $prefixes ?? app(ThreadPrefixRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): ThreadPrefix
    {
        if (!$command instanceof CreateThreadPrefixCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateThreadPrefixCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:1|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        if ($slug === '') {
            $slug = 'prefix-' . substr(md5(uniqid('', true)), 0, 8);
        }

        $prefix = new ThreadPrefix();
        $prefix->name = $command->name;
        $prefix->slug = $slug;
        $prefix->bg_color = $command->bgColor;
        $prefix->text_color = $command->textColor;
        $prefix->icon = $command->icon;
        $prefix->css_class = $command->cssClass;
        $prefix->is_active = $command->isActive;
        $prefix->auto_lock = $command->autoLock;
        $prefix->auto_pin = $command->autoPin;
        $prefix->order_num = $command->orderNum;

        $this->prefixes->saveWithRelations($prefix, $command->categoryIds, $command->roleIds);

        return $prefix;
    }
}
