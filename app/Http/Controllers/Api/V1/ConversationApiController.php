<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\Conversation\SendMessageCommand;
use App\Cqrs\Commands\Conversation\SendMessageHandler;
use App\Cqrs\Commands\Conversation\StartConversationCommand;
use App\Cqrs\Commands\Conversation\StartConversationHandler;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Messaging\Domain\Repository\ConversationMessageRepositoryInterface;
use App\Modules\Messaging\Domain\Repository\ConversationRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;

class ConversationApiController extends ApiController
{
    private ConversationRepositoryInterface $conversations;
    private ConversationMessageRepositoryInterface $messages;
    private Translator $translator;
    private PrincipalAuthorizationInterface $authorization;
    private CommandBusInterface $commands;

    public function __construct(
        ?ConversationRepositoryInterface $conversations = null,
        ?ConversationMessageRepositoryInterface $messages = null,
        ?Translator $translator = null,
        ?PrincipalAuthorizationInterface $authorization = null,
        ?CommandBusInterface $commands = null
    ) {
        $container = Container::getInstance();
        $this->conversations = $conversations ?? $container->get(ConversationRepositoryInterface::class);
        $this->messages = $messages ?? $container->get(ConversationMessageRepositoryInterface::class);
        $this->translator = $translator ?? $container->get(Translator::class);
        $this->authorization = $authorization ?? $container->get(PrincipalAuthorizationInterface::class);
        $this->commands = $commands ?? ($conversations === null && $messages === null && $container->has(CommandBusInterface::class)
            ? $container->get(CommandBusInterface::class)
            : $this->createScopedCommandBus($container));
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $conversations = $this->conversations->findBy(['creator_id' => $currentUserId], ['id' => 'DESC'], 50);
        if (empty($conversations)) {
            $conversations = $this->conversations->findBy([], ['id' => 'DESC'], 50);
        }

        $result = [];
        foreach ($conversations as $c) {
            $latestMsg = $this->messages->findBy(['conversation_id' => $c->id], ['id' => 'DESC'], 1)[0] ?? null;
            $senderId = $latestMsg ? $latestMsg->sender_id : $c->creator_id;
            $isUnread = $latestMsg ? (!$latestMsg->is_read || $latestMsg->read_at === null) : false;
            $result[] = [
                'id' => $c->id,
                'title' => $c->title,
                'sender' => $this->translator->trans('admin.common.user') . ' #' . $senderId,
                'initials' => 'U' . $senderId,
                'bg' => 'bg-brand-600',
                'excerpt' => $latestMsg ? $latestMsg->message : $this->translator->trans('messages.no_messages'),
                'time' => $this->translator->trans('messages.recently'),
                'unread' => $isUnread,
            ];
        }

        return $this->jsonResponse($result);
    }

    public function markAllAsRead(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $conversations = $this->conversations->findBy(['creator_id' => $currentUserId]);
        if (empty($conversations)) {
            return $this->jsonResponse([
                'message' => $this->translator->trans('messages.all_marked_read'),
                'updated_count' => 0,
            ]);
        }

        $now = date('Y-m-d H:i:s');
        $updatedCount = 0;

        foreach ($conversations as $c) {
            $messages = $this->messages->findBy(['conversation_id' => $c->id]);
            foreach ($messages as $msg) {
                if ($msg instanceof ConversationMessage && (!$msg->is_read || $msg->read_at === null)) {
                    $msg->is_read = true;
                    $msg->read_at = $now;
                    $this->messages->save($msg);
                    $updatedCount++;
                }
            }
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.all_marked_read'),
            'updated_count' => $updatedCount,
        ]);
    }

    public function unreadCount(Psr7Request $request): Psr7Response
    {
        $currentUserId = $this->authenticatedUserId($request);
        $conversations = $this->conversations->findBy(['creator_id' => $currentUserId]);
        $count = 0;
        foreach ($conversations as $c) {
            $messages = $this->messages->findBy(['conversation_id' => $c->id]);
            foreach ($messages as $msg) {
                if ($msg instanceof ConversationMessage && (!$msg->is_read || $msg->read_at === null) && $msg->sender_id !== $currentUserId) {
                    $count++;
                    break;
                }
            }
        }
        return $this->jsonResponse(['unread_count' => $count]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $title = trim($body['title'] ?? '');
        $creatorId = $this->authenticatedUserId($request);
        $messageText = trim($body['message'] ?? '');

        if ($title === '' || $messageText === '') {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.title_message')]), 422);
        }

        $conversation = $this->commands->dispatch(new StartConversationCommand(
            creatorId: $creatorId,
            recipientId: (int)($body['recipient_id'] ?? 0),
            title: \App\Security\XssFilter::sanitize($title),
            initialMessage: \App\Security\XssFilter::cleanHtml($messageText),
            requireRecipient: false
        ));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.created_successfully'),
            'conversation' => $conversation,
        ], 201);
    }

    public function messages(Psr7Request $request, int $conversationId): Psr7Response
    {
        $conversation = $this->conversations->find($conversationId);
        if (!$conversation instanceof Conversation) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($conversation->creator_id !== $currentUserId && !$this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::PM_VIEW_ALL)) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $messages = $this->messages->findBy(['conversation_id' => $conversationId]);
        $now = date('Y-m-d H:i:s');
        foreach ($messages as $msg) {
            if ($msg instanceof ConversationMessage && (!$msg->is_read || $msg->read_at === null)) {
                $msg->is_read = true;
                $msg->read_at = $now;
                $this->messages->save($msg);
            }
        }

        return $this->jsonResponse(['data' => $messages]);
    }

    public function sendMessage(Psr7Request $request, int $conversationId): Psr7Response
    {
        $conversation = $this->conversations->find($conversationId);
        if (!$conversation instanceof Conversation) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $currentUserId = $this->authenticatedUserId($request);
        if ($conversation->creator_id !== $currentUserId && !$this->authorization->allows($currentUserId, \App\Domain\Enums\SystemCapability::PM_VIEW_ALL)) {
            return $this->jsonError($this->translator->trans('errors.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $messageText = trim($body['message'] ?? '');

        if ($messageText === '') {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => __('validation.fields.message')]), 422);
        }

        $msg = $this->commands->dispatch(new SendMessageCommand(
            conversationId: $conversationId,
            senderId: $currentUserId,
            message: \App\Security\XssFilter::cleanHtml($messageText)
        ));

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.created_successfully'),
            'data' => $msg,
        ], 201);
    }

    private function createScopedCommandBus(Container $container): CommandBusInterface
    {
        $bus = new CommandBus($container);
        $bus->register(StartConversationCommand::class, new StartConversationHandler($this->conversations, null, $this->messages));
        $bus->register(SendMessageCommand::class, new SendMessageHandler($this->conversations, $this->messages));
        return $bus;
    }
}
