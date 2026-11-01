<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Tag;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Tag;
use App\Modules\Forum\Domain\Repository\TagRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class CreateTagHandler implements CommandHandlerInterface
{
    private TagRepositoryInterface $tags;
    private Validator $validator;

    public function __construct(?TagRepositoryInterface $tags = null, ?Validator $validator = null)
    {
        $this->tags = $tags ?? app(TagRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Tag
    {
        if (!$command instanceof CreateTagCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CreateTagCommand::class);
        }

        $errors = $this->validator->validate([
            'name' => $command->name,
        ], [
            'name' => 'required|min:2|max:50',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $slug = strtolower(trim((string)preg_replace('/[^A-Za-z0-9-]+/', '-', $command->name), '-'));
        $existing = $this->tags->findBySlug($slug);
        if ($existing !== null) {
            throw new ValidationException(['name' => [__('validation.unique')]]);
        }

        $tag = new Tag();
        $tag->name = $command->name;
        $tag->slug = $slug;
        $tag->color = $command->color;
        $tag->icon = $command->icon;

        $this->tags->save($tag);

        return $tag;
    }
}
