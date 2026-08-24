<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\ConversationMessage;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class ConversationApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $conversations = $this->em->findAll(Conversation::class);
        return $this->jsonResponse(['data' => $conversations]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $title = trim($body['title'] ?? '');
        $creatorId = (int)($request->getAttribute('user_id') ?? $body['creator_id'] ?? 1);
        $messageText = trim($body['message'] ?? '');

        if ($title === '' || $messageText === '') {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'title/message']), 422);
        }

        $conversation = new Conversation();
        $conversation->title = \App\Security\XssFilter::sanitize($title);
        $conversation->creator_id = $creatorId;
        $this->em->save($conversation);

        $msg = new ConversationMessage();
        $msg->conversation_id = $conversation->id;
        $msg->sender_id = $creatorId;
        $msg->message = \App\Security\XssFilter::cleanHtml($messageText);
        $this->em->save($msg);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.created_successfully'),
            'conversation' => $conversation,
        ], 201);
    }

    public function messages(Psr7Request $request, int $conversationId): Psr7Response
    {
        /** @var Conversation|null $conversation */
        $conversation = $this->em->find(Conversation::class, $conversationId);
        if (!$conversation) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

        // IDOR Authorization Check: User must be conversation creator or admin
        if ($conversation->creator_id !== $currentUserId && !$isAdmin) {
            return $this->jsonError($this->translator->trans('error.forbidden'), 403);
        }

        $messages = $this->em->findBy(ConversationMessage::class, ['conversation_id' => $conversationId]);
        return $this->jsonResponse(['data' => $messages]);
    }

    public function sendMessage(Psr7Request $request, int $conversationId): Psr7Response
    {
        /** @var Conversation|null $conversation */
        $conversation = $this->em->find(Conversation::class, $conversationId);
        if (!$conversation) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

        // IDOR Authorization Check: User must be conversation creator or admin
        if ($conversation->creator_id !== $currentUserId && !$isAdmin) {
            return $this->jsonError($this->translator->trans('error.forbidden'), 403);
        }

        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $messageText = trim($body['message'] ?? '');

        if ($messageText === '') {
            return $this->jsonError($this->translator->trans('validation.required', ['field' => 'message']), 422);
        }

        $msg = new ConversationMessage();
        $msg->conversation_id = $conversationId;
        $msg->sender_id = $currentUserId;
        $msg->message = \App\Security\XssFilter::cleanHtml($messageText);
        $this->em->save($msg);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.created_successfully'),
            'data' => $msg,
        ], 201);
    }
}
