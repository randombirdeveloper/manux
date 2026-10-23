<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class RealtimeStreamApiController extends ApiController
{
    private RealtimeStreamProviderInterface $provider;

    public function __construct(?RealtimeStreamProviderInterface $provider = null)
    {
        $this->provider = $provider ?? app(RealtimeStreamProviderInterface::class);
    }

    public function typing(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = (array)$request->getParsedBody();
        $channel = preg_replace('/[^a-zA-Z0-9_\-.]/', '', (string)($body['channel'] ?? 'global')) ?? 'global';
        if (!\App\Realtime\ChannelAuthorizer::authorize($userId, $channel)) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $username = (string)($body['username'] ?? 'User');

        $this->provider->recordTyping($channel, $userId, $username);

        return $this->jsonResponse([
            'status' => 'ok',
            'channel' => $channel,
            'active_typers' => $this->provider->getActiveTypers($channel),
        ]);
    }

    public function events(ServerRequestInterface $request, string $channel): Psr7Response
    {
        $cleanChannel = preg_replace('/[^a-zA-Z0-9_\-.]/', '', $channel) ?? 'global';
        $userId = $this->currentUserId($request);
        if (!\App\Realtime\ChannelAuthorizer::authorize($userId, $cleanChannel)) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $history = $this->provider->getChannelHistory($cleanChannel, 20);
        $typers = $this->provider->getActiveTypers($cleanChannel);

        return $this->jsonResponse([
            'channel' => $cleanChannel,
            'active_typers' => $typers,
            'events' => $history,
        ]);
    }

    public function stream(ServerRequestInterface $request, string $channel): Psr7Response
    {
        $cleanChannel = preg_replace('/[^a-zA-Z0-9_\-.]/', '', $channel) ?? 'global';
        $userId = $this->currentUserId($request);
        if (!\App\Realtime\ChannelAuthorizer::authorize($userId, $cleanChannel)) {
            return $this->jsonError('errors.forbidden', 403);
        }
        $history = $this->provider->getChannelHistory($cleanChannel, 10);

        $ssePayload = "retry: 3000\n\n";
        foreach ($history as $ev) {
            $json = json_encode($ev, JSON_UNESCAPED_UNICODE);
            $ssePayload .= "event: " . ($ev['event'] ?? 'message') . "\ndata: " . $json . "\n\n";
        }

        return new Psr7Response(200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ], $ssePayload);
    }
}
