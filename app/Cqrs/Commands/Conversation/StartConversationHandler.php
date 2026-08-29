<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Repositories\ConversationRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class StartConversationHandler implements CommandHandlerInterface
{
    private ConversationRepositoryInterface $conversations;
    private UserRepositoryInterface $users;
    private EntityStoreInterface $em;
    private Validator $validator;

    public function __construct(
        ?ConversationRepositoryInterface $conversations = null,
        ?UserRepositoryInterface $users = null,
        ?EntityStoreInterface $em = null,
        ?Validator $validator = null
    ) {
        $this->conversations = $conversations ?? app(ConversationRepositoryInterface::class);
        $this->users = $users ?? app(UserRepositoryInterface::class);
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Conversation
    {
        assert($command instanceof StartConversationCommand);

        $errors = $this->validator->validate([
            'title' => $command->title,
            'message' => $command->initialMessage,
        ], [
            'title' => 'required|min:3|max:255',
            'message' => 'required|min:1',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $recipient = $this->users->find($command->recipientId);
        if ($recipient === null) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $conversation = new Conversation();
        $conversation->title = $command->title;
        $conversation->creator_id = $command->creatorId;

        $this->conversations->save($conversation);

        $message = new ConversationMessage();
        $message->conversation_id = (int)$conversation->id;
        $message->sender_id = $command->creatorId;
        $message->message = $command->initialMessage;
        $message->is_read = false;

        $this->em->save($message);

        return $conversation;
    }
}
