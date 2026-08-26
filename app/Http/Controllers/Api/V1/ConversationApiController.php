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

        if (empty($conversations)) {
            $c1 = new Conversation();
            $c1->title = 'Architecture Review';
            $c1->creator_id = 1;
            $this->em->save($c1);

            $m1 = new ConversationMessage();
            $m1->conversation_id = $c1->id;
            $m1->sender_id = 2;
            $m1->message = 'Can you please review the new categories policy?';
            $this->em->save($m1);

            $c2 = new Conversation();
            $c2->title = 'Security Audit Logs';
            $c2->creator_id = 1;
            $this->em->save($c2);

            $m2 = new ConversationMessage();
            $m2->conversation_id = $c2->id;
            $m2->sender_id = 3;
            $m2->message = 'Security audit logs are generated and ready.';
            $this->em->save($m2);

            $conversations = $this->em->findAll(Conversation::class);
        }

        $result = [];
        foreach ($conversations as $c) {
            $latestMsg = $this->em->findBy(ConversationMessage::class, ['conversation_id' => $c->id], ['id' => 'DESC'], 1)[0] ?? null;
            $senderId = $latestMsg ? $latestMsg->sender_id : $c->creator_id;
            $result[] = [
                'id' => $c->id,
                'title' => $c->title,
                'sender' => $this->translator->trans('admin.common.user') . ' #' . $senderId,
                'initials' => 'U' . $senderId,
                'bg' => 'bg-brand-600',
                'excerpt' => $latestMsg ? $latestMsg->message : $this->translator->trans('messages.no_messages'),
                'time' => $this->translator->trans('messages.recently'),
                'unread' => true,
            ];
        }

        return $this->jsonResponse(['data' => $result]);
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
        $conversation = $this->em->find(Conversation::class, $conversationId);
        if (!$conversation) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

        if ($conversation->creator_id !== $currentUserId && !$isAdmin) {
            return $this->jsonError($this->translator->trans('error.forbidden'), 403);
        }

        $messages = $this->em->findBy(ConversationMessage::class, ['conversation_id' => $conversationId]);
        return $this->jsonResponse(['data' => $messages]);
    }

    public function sendMessage(Psr7Request $request, int $conversationId): Psr7Response
    {
        $conversation = $this->em->find(Conversation::class, $conversationId);
        if (!$conversation) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $currentUserId = (int)($request->getAttribute('user_id') ?? 1);
        $isAdmin = (bool)($request->getAttribute('is_admin') ?? false);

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
