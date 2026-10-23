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
        $this->manager = $manager ?? $this->resolveService(DirectMessageManagerInterface::class);
    }

    public function recipients(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $params = $request->getQueryParams();
        $query = trim((string)($params['q'] ?? $params['query'] ?? ''));

        if (mb_strlen($query, 'UTF-8') < 2) {
            return $this->jsonResponse([
                'count' => 0,
                'users' => [],
            ]);
        }

        $tenantId = $this->resolveTenantId($request);
        $userRepo = $this->resolveOptionalService(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class);

        $results = [];
        if ($userRepo !== null) {
            $criteria = [
                'username' => ['operator' => 'LIKE', 'value' => '%' . $query . '%'],
                'is_active' => true,
            ];
            if ($tenantId > 0) {
                $criteria['tenant_id'] = $tenantId;
            }

            $users = $userRepo->findBy($criteria, ['username' => 'ASC'], 20);
            foreach ($users as $u) {
                $uId = (int)($u->id ?? 0);
                if ($uId <= 0 || $uId === $userId) {
                    continue;
                }
                $rawAvatar = (string)($u->avatar ?? '');
                $avatarUrl = $rawAvatar !== '' && class_exists(\App\Core\UploadPathConfig::class)
                    ? (\App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) ?: $rawAvatar)
                    : ($rawAvatar !== '' ? $rawAvatar : null);

                $results[] = [
                    'id' => $uId,
                    'username' => (string)$u->username,
                    'avatar_url' => $avatarUrl,
                ];
            }
        }

        return $this->jsonResponse([
            'count' => count($results),
            'users' => $results,
        ]);
    }

    public function conversations(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $tenantId = $this->resolveTenantId($request);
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

        $cId = (int)$id ?: (int)($request->getQueryParams()['id'] ?? $request->getQueryParams()['conversation_id'] ?? 0);
        $tenantId = $this->resolveTenantId($request);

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

        $tenantId = $this->resolveTenantId($request);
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

        $body = (array)$request->getParsedBody();
        $cId = (int)$id ?: (int)($body['conversation_id'] ?? $body['id'] ?? 0);
        $tenantId = $this->resolveTenantId($request);

        if (method_exists($this->manager, 'isParticipant') && !$this->manager->isParticipant($cId, $userId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        if (method_exists($this->manager, 'isTenantAllowed') && !$this->manager->isTenantAllowed($cId, $tenantId)) {
            return $this->jsonError('plugins.direct_message.unauthorized', 403);
        }

        $success = $this->manager->markAsRead($cId, $userId, $tenantId);

        return $this->jsonResponse(['success' => $success]);
    }

    public function delete(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = (array)$request->getParsedBody();
        $messageId = (int)$id ?: (int)($body['message_id'] ?? $body['id'] ?? 0);
        if ($messageId <= 0) {
            return $this->jsonError('messages.dm_message_not_found', 404);
        }

        $success = $this->manager->deleteMessage($messageId, $userId);
        if (!$success) {
            return $this->jsonError('messages.dm_delete_unauthorized', 403);
        }

        return $this->jsonResponse(['success' => true]);
    }

    public function typing(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = (array)$request->getParsedBody();
        $cId = (int)$id ?: (int)($body['conversation_id'] ?? $body['id'] ?? 0);
        $isTyping = isset($body['is_typing']) ? (bool)$body['is_typing'] : true;

        $success = $this->manager->setTyping($cId, $userId, $isTyping);
        return $this->jsonResponse(['success' => $success]);
    }

    public function seen(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = (array)$request->getParsedBody();
        $cId = (int)$id ?: (int)($body['conversation_id'] ?? $body['id'] ?? 0);
        $lastSeenId = (int)($body['last_seen_message_id'] ?? $body['message_id'] ?? 0);

        $success = $this->manager->markSeen($cId, $userId, $lastSeenId);
        return $this->jsonResponse(['success' => $success]);
    }

    public function status(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $cId = (int)$id;
        $status = $this->manager->getConversationStatus($cId, $userId);
        return $this->jsonResponse($status);
    }

    private function resolveTenantId(ServerRequestInterface $request): int
    {
        $dbId = (int)$request->getAttribute('tenant_database_id', 0);
        if ($dbId > 0) {
            return $dbId;
        }
        $raw = $request->getAttribute('tenant_id', 0);
        return is_numeric($raw) ? (int)$raw : 0;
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
