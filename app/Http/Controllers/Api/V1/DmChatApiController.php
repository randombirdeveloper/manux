<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\DirectMessageManagerInterface;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class DmChatApiController extends ApiController
{
    private DirectMessageManagerInterface $manager;

    public function __construct(?DirectMessageManagerInterface $manager = null)
    {
        $this->manager = $manager ?? app(DirectMessageManagerInterface::class);
    }

    public function conversations(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $tenantId = (int)$request->getAttribute('tenant_id', 0);
        $conversations = $this->manager->getConversations($userId, 20, $tenantId);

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
        $tenantId = (int)$request->getAttribute('tenant_id', 0);

        if (method_exists($this->manager, 'isParticipant') && !$this->manager->isParticipant($cId, $userId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        if (method_exists($this->manager, 'isTenantAllowed') && !$this->manager->isTenantAllowed($cId, $tenantId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        $messages = $this->manager->getMessages($cId, $userId, 50, $tenantId);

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

        $tenantId = (int)$request->getAttribute('tenant_id', 0);
        $result = $this->manager->sendMessage($userId, $recipientId, $conversationId, $messageText, $tenantId);

        if (!empty($result['error'])) {
            $err = (string)$result['error'];
            $code = match ($err) {
                'plugins.direct_message.recipient_not_found' => 404,
                'plugins.direct_message.unauthorized' => 403,
                'messages.dm_privacy_blocked' => 403,
                default => 422,
            };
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
        $tenantId = (int)$request->getAttribute('tenant_id', 0);

        if (method_exists($this->manager, 'isParticipant') && !$this->manager->isParticipant($cId, $userId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        if (method_exists($this->manager, 'isTenantAllowed') && !$this->manager->isTenantAllowed($cId, $tenantId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        $success = $this->manager->markAsRead($cId, $userId, $tenantId);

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

        return $this->currentUserId($request);
    }
}
