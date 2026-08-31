<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Conversation;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Domain\Repositories\ConversationRepositoryInterface;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Validation\Validator;

class SendMessageHandler implements CommandHandlerInterface
{
    private ConversationRepositoryInterface $conversations;
    private EntityStoreInterface $em;
    private Validator $validator;

    public function __construct(
        ?ConversationRepositoryInterface $conversations = null,
        ?EntityStoreInterface $em = null,
        ?Validator $validator = null
    ) {
        $this->conversations = $conversations ?? app(ConversationRepositoryInterface::class);
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->validator = $validator ?? new Validator();
    }

    public function handle(object $command): ConversationMessage
    {
        assert($command instanceof SendMessageCommand);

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

        $this->em->save($msg);

        $conversation->updated_at = date('Y-m-d H:i:s');
        $this->conversations->save($conversation);

        return $msg;
    }
}
