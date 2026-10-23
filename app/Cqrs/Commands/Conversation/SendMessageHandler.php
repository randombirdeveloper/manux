<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Core\Container;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Validation\Validator;

class SendMessageHandler implements CommandHandlerInterface
{
    private ConversationRepositoryInterface $conversations;
    private ConversationMessageRepositoryInterface $messages;
    private Validator $validator;

    public function __construct(
        ?ConversationRepositoryInterface $conversations = null,
        ?ConversationMessageRepositoryInterface $messages = null,
        ?Validator $validator = null
    ) {
        $container = Container::getInstance();
        $this->conversations = $conversations ?? $container->get(ConversationRepositoryInterface::class);
        $this->messages = $messages ?? $container->get(ConversationMessageRepositoryInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): ConversationMessage
    {
        if (!$command instanceof SendMessageCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . SendMessageCommand::class);
        }

        $errors = $this->validator->validate([
            'message' => $command->message,
        ], [
            'message' => 'required|min:1',
        ]);

        if (!empty($errors)) {
            throw new ValidationException($errors);
        }

        $conversation = $this->conversations->find($command->conversationId);
        if (!$conversation instanceof Conversation) {
            throw new NotFoundException(__('errors.not_found'));
        }

        $msg = new ConversationMessage();
        $msg->conversation_id = $command->conversationId;
        $msg->sender_id = $command->senderId;
        $msg->message = $command->message;
        $msg->is_read = false;

        $this->messages->save($msg);

        $conversation->updated_at = date('Y-m-d H:i:s');
        $this->conversations->save($conversation);

        return $msg;
    }
}
