<?php

declare(strict_types=1);

namespace App\Plugins\LiveInteractionsPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Realtime\BroadcastManager;
use App\Plugins\LiveInteractionsPlugin\LiveTopicRegistry;
use Psr\Http\Message\ServerRequestInterface;

final class LiveInteractionsController extends ApiController
{
    public function __construct(
        private readonly BroadcastManager $broadcasts,
        private readonly LiveTopicRegistry $topics
    ) {
    }

    public function typing(ServerRequestInterface $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $username = (string)($_SESSION['username'] ?? $userId);
        $topic = $this->topics->thread($id, 'typing');
        $published = $this->broadcasts->publish($topic, [
            'event' => 'typing',
            'thread_id' => $id,
            'user_id' => $userId,
            'username' => $username,
        ]);

        return $this->jsonResponse(['published' => $published, 'topic' => $topic]);
    }

    public function presence(ServerRequestInterface $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $topic = $this->topics->thread($id, 'presence');
        $this->broadcasts->joinPresence($topic, $userId, [
            'username' => (string)($_SESSION['username'] ?? $userId),
            'avatar' => (string)($_SESSION['avatar'] ?? ''),
        ]);

        return $this->jsonResponse(['topic' => $topic, 'members' => $this->broadcasts->getOnlineUsers($topic)]);
    }

    public function leave(ServerRequestInterface $request, int $id): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $topic = $this->topics->thread($id, 'presence');
        $this->broadcasts->leavePresence($topic, $userId);

        return $this->jsonResponse(['topic' => $topic, 'members' => $this->broadcasts->getOnlineUsers($topic)]);
    }

    public function vote(ServerRequestInterface $request, int $id): Psr7Response
    {
        $body = (array)$request->getParsedBody();
        $postId = max(1, (int)($body['post_id'] ?? 0));
        $score = (int)($body['score'] ?? 0);
        $topic = $this->topics->thread($id, 'votes');
        $published = $this->broadcasts->publish($topic, [
            'event' => 'vote_updated',
            'thread_id' => $id,
            'post_id' => $postId,
            'score' => $score,
        ]);

        return $this->jsonResponse(['published' => $published, 'topic' => $topic]);
    }
}
