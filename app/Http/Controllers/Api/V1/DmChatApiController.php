<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Infrastructure\Services\DefaultDirectMessageManager;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class DmChatApiController extends ApiController
{
    private DirectMessageManagerInterface $manager;

    public function __construct(?DirectMessageManagerInterface $manager = null)
    {
        $this->manager = $manager ?? (function_exists('app') && app()->has(DirectMessageManagerInterface::class) ? app(DirectMessageManagerInterface::class) : new DefaultDirectMessageManager());
    }

    public function conversations(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $conversations = $this->manager->getConversations($userId);

        return $this->jsonResponse([
            'count' => count($conversations),
            'conversations' => $conversations,
        ]);
    }

    public function messages(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $cId = (int)$id;
        $messages = $this->manager->getMessages($cId, $userId);

        return $this->jsonResponse([
            'conversation_id' => $cId,
            'count' => count($messages),
            'messages' => $messages,
        ]);
    }

    public function send(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = $request->getParsedBody();
        $recipientId = is_array($body) ? (int)($body['recipient_id'] ?? 0) : 0;
        $conversationId = is_array($body) ? (int)($body['conversation_id'] ?? 0) : 0;
        $messageText = is_array($body) ? trim((string)($body['content'] ?? $body['message'] ?? '')) : '';

        if ($messageText === '') {
            return $this->jsonError('validation.required', 422, ['field' => 'content']);
        }

        $result = $this->manager->sendMessage($userId, $recipientId, $conversationId, $messageText);

        if (!empty($result['error'])) {
            $err = (string)$result['error'];
            $code = ($err === 'plugins.direct_message.recipient_not_found') ? 404 : 422;
            return $this->jsonError($err, $code);
        }

        return $this->jsonResponse($result, 201);
    }

    public function read(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $cId = (int)$id;
        $success = $this->manager->markAsRead($cId, $userId);

        return $this->jsonResponse(['success' => $success]);
    }

    private function resolveUserId(ServerRequestInterface $request): int
    {
        $attrId = (int)$request->getAttribute('auth_user_id', 0);
        if ($attrId > 0) {
            return $attrId;
        }

        if (!empty($_SESSION['user']['id'])) {
            return (int)$_SESSION['user']['id'];
        }

        if (!empty($_SESSION['admin_user_id'])) {
            return (int)$_SESSION['admin_user_id'];
        }

        return 1;
    }
}
