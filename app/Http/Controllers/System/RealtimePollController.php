<?php

declare(strict_types=1);

namespace App\Http\Controllers\System;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Http\Psr7Response;
use App\Realtime\ChannelAuthorizer;
use App\Realtime\LocalRingBufferBroadcastPublisher;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class RealtimePollController
{
    public function __construct(
        private readonly ?BroadcastPublisherInterface $publisher = null
    ) {
    }

    public function poll(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $rawTopics = (string)($query['topics'] ?? ($query['topic'] ?? ''));
        $sinceId = max(0, (int)($query['since_id'] ?? 0));
        $limit = max(1, min(50, (int)($query['limit'] ?? 25)));

        $requestedTopics = array_values(array_filter(
            array_map('trim', explode(',', $rawTopics)),
            static fn (string $t): bool => $t !== ''
        ));

        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $authorizedTopics = [];
        foreach ($requestedTopics as $topic) {
            if ($this->isPublicTopic($topic) || ($userId > 0 && ChannelAuthorizer::authorize($userId, $topic))) {
                $authorizedTopics[] = $topic;
            }
        }

        if ($requestedTopics !== [] && $authorizedTopics === []) {
            return new Psr7Response(
                200,
                ['Content-Type' => 'application/json'],
                (string)json_encode([
                    'status' => 'ok',
                    'events' => [],
                    'last_id' => $sinceId,
                ], JSON_UNESCAPED_UNICODE)
            );
        }

        $publisher = $this->resolveLocalPublisher();
        $events = $publisher->pollEvents($authorizedTopics, $sinceId, $limit);
        $lastId = $sinceId;
        foreach ($events as $event) {
            $eventId = (int)($event['id'] ?? 0);
            if ($eventId > $lastId) {
                $lastId = $eventId;
            }
        }

        return new Psr7Response(
            200,
            ['Content-Type' => 'application/json'],
            (string)json_encode([
                'status' => 'ok',
                'events' => $events,
                'last_id' => $lastId,
            ], JSON_UNESCAPED_UNICODE)
        );
    }

    private function isPublicTopic(string $topic): bool
    {
        return str_starts_with($topic, 'thread.')
            || str_starts_with($topic, 'category.')
            || $topic === 'presence.forum'
            || $topic === 'system.announcements';
    }

    private function resolveLocalPublisher(): LocalRingBufferBroadcastPublisher
    {
        if ($this->publisher instanceof LocalRingBufferBroadcastPublisher) {
            return $this->publisher;
        }

        if (function_exists('app') && app()->has(LocalRingBufferBroadcastPublisher::class)) {
            $resolved = app(LocalRingBufferBroadcastPublisher::class);
            if ($resolved instanceof LocalRingBufferBroadcastPublisher) {
                return $resolved;
            }
        }

        return new LocalRingBufferBroadcastPublisher();
    }
}
