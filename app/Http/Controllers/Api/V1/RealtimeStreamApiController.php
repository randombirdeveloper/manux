<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class RealtimeStreamApiController extends ApiController
{
    private RealtimeStreamProviderInterface $streamProvider;

    public function __construct(?RealtimeStreamProviderInterface $streamProvider = null)
    {
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : new DefaultRealtimeStreamProvider());
    }

    public function typing(ServerRequestInterface $request): Psr7Response
    {
        $userId = (int)$request->getAttribute('auth_user_id', 0);
        $body = (array)$request->getParsedBody();
        $channel = (string)($body['channel'] ?? 'global');
        $username = (string)($body['username'] ?? 'User');

        $this->streamProvider->recordTyping($channel, $userId, $username);

        return $this->jsonResponse([
            'status' => 'ok',
            'channel' => $channel,
            'active_typers' => $this->streamProvider->getActiveTypers($channel),
        ]);
    }

    public function events(ServerRequestInterface $request, string $channel): Psr7Response
    {
        $cleanChannel = preg_replace('/[^a-zA-Z0-9_\-]/', '', $channel) ?? 'global';
        $history = $this->streamProvider->getChannelHistory($cleanChannel, 20);
        $typers = $this->streamProvider->getActiveTypers($cleanChannel);

        return $this->jsonResponse([
            'channel' => $cleanChannel,
            'active_typers' => $typers,
            'events' => $history,
        ]);
    }

    public function stream(ServerRequestInterface $request, string $channel): Psr7Response
    {
        $cleanChannel = preg_replace('/[^a-zA-Z0-9_\-]/', '', $channel) ?? 'global';
        $history = $this->streamProvider->getChannelHistory($cleanChannel, 10);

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
