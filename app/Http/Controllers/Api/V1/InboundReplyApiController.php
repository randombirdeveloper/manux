<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Core\Config;
use App\Core\FeatureFlagManager;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Services\InboundEmailTokenManager;
use Throwable;

final class InboundReplyApiController extends ApiController
{
    private InboundEmailTokenManager $tokenManager;
    private CreatePostHandler $postHandler;
    private FeatureFlagManager $featureFlags;

    public function __construct(
        ?InboundEmailTokenManager $tokenManager = null,
        ?CreatePostHandler $postHandler = null,
        ?FeatureFlagManager $featureFlags = null
    ) {
        $this->tokenManager = $tokenManager ?? app(InboundEmailTokenManager::class);
        $this->postHandler = $postHandler ?? app(CreatePostHandler::class);
        $this->featureFlags = $featureFlags ?? app(FeatureFlagManager::class);
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        if (!$this->featureFlags->isEnabled('reply_by_email', null, $tenantId)) {
            return $this->jsonError('errors.forbidden', 403);
        }

        $rawBody = (string)$request->getBody();
        if (!$this->verifySignature($request, $rawBody)) {
            return $this->jsonError('errors.unauthorized', 401);
        }

        $body = json_decode($rawBody, true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $messageId = trim((string)($body['message_id'] ?? ''));
        if ($messageId !== '' && $this->tokenManager->isMessageProcessed($messageId, $tenantId)) {
            return $this->jsonResponse([
                'status' => 'already_processed',
                'message_id' => $messageId,
            ], 202);
        }

        $token = $this->extractToken($body);
        if ($token === '') {
            return $this->jsonError('validation.invalid_token', 422);
        }

        $tokenRecord = $this->tokenManager->validateToken($token, $tenantId);
        if ($tokenRecord === null) {
            return $this->jsonError('validation.invalid_token', 422);
        }

        $content = trim((string)($body['text'] ?? $body['content'] ?? $body['html'] ?? ''));
        if ($content === '') {
            return $this->jsonError('validation.required', 422);
        }

        try {
            $userId = (int)$tokenRecord['user_id'];
            $threadId = (int)$tokenRecord['thread_id'];
            $command = new CreatePostCommand($threadId, $userId, $content);
            $post = $this->postHandler->handle($command);

            $this->tokenManager->markUsed((int)$tokenRecord['id']);
            if ($messageId !== '') {
                $this->tokenManager->recordMessageProcessed($messageId, 'processed', (int)$post->id, null, $tenantId);
            }

            return $this->jsonResponse([
                'status' => 'accepted',
                'post_id' => (int)$post->id,
                'thread_id' => $threadId,
            ], 202);
        } catch (Throwable $e) {
            if ($messageId !== '') {
                $this->tokenManager->recordMessageProcessed($messageId, 'failed', null, $e->getMessage(), $tenantId);
            }
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    private function verifySignature(Psr7Request $request, string $rawBody): bool
    {
        $secret = (string)Config::get('mail.inbound_webhook_secret', '');
        if ($secret === '') {
            return true;
        }

        $signature = (string)($request->getHeaderLine('X-Webhook-Signature') ?: $request->getHeaderLine('X-Hub-Signature-256'));
        $timestamp = (string)$request->getHeaderLine('X-Webhook-Timestamp');

        if ($signature === '' || $timestamp === '') {
            return false;
        }

        $ts = (int)$timestamp;
        if (abs(time() - $ts) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    private function extractToken(array $body): string
    {
        if (!empty($body['token']) && is_string($body['token'])) {
            return trim($body['token']);
        }

        $recipient = (string)($body['recipient'] ?? $body['to'] ?? '');
        if (preg_match('/reply\+([a-zA-Z0-9_-]+)@/', $recipient, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }
}
