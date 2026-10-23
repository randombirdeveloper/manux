<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Core\Container;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Validation\Validator;

class StartConversationHandler implements CommandHandlerInterface
{
    private ConversationRepositoryInterface $conversations;
    private ?UserRepositoryInterface $users;
    private ConversationMessageRepositoryInterface $messages;
    private Validator $validator;

    public function __construct(
        ?ConversationRepositoryInterface $conversations = null,
        ?UserRepositoryInterface $users = null,
        ?ConversationMessageRepositoryInterface $messages = null,
        ?Validator $validator = null
    ) {
        $container = Container::getInstance();
        $this->conversations = $conversations ?? $container->get(ConversationRepositoryInterface::class);
        $this->users = $users ?? ($container !== null && $container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null);
        $this->messages = $messages ?? $container->get(ConversationMessageRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): Conversation
    {
        if (!$command instanceof StartConversationCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . StartConversationCommand::class);
        }

        if ($command->requireRecipient) {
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

            $recipient = $this->users?->find($command->recipientId);
            if ($recipient === null) {
                throw new NotFoundException(__('errors.not_found'));
            }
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

        $this->messages->save($message);

        return $conversation;
    }
}
