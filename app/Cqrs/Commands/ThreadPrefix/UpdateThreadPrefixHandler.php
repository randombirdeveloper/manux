<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\ThreadPrefix;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class UpdateThreadPrefixHandler implements CommandHandlerInterface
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
        if (!$command instanceof UpdateThreadPrefixCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . UpdateThreadPrefixCommand::class);
        }

        $prefix = $this->prefixes->find($command->id);
        if (!$prefix instanceof ThreadPrefix) {
            throw new NotFoundException(__('admin.modules.prefixes.not_found'));
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:1|max:100',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $prefix->name = $command->name;
        $prefix->bg_color = $command->bgColor;
        $prefix->text_color = $command->textColor;
        $prefix->icon = $command->icon;
        $prefix->css_class = $command->cssClass;
        $prefix->is_active = $command->isActive;
        $prefix->auto_lock = $command->autoLock;
        $prefix->auto_pin = $command->autoPin;
        $prefix->order_num = $command->orderNum;
        $prefix->updated_at = date('Y-m-d H:i:s');

        $this->prefixes->saveWithRelations($prefix, $command->categoryIds, $command->roleIds);

        return $prefix;
    }
}
