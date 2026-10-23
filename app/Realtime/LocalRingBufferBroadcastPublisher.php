<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Core\Path;

final class LocalRingBufferBroadcastPublisher implements BroadcastPublisherInterface
{
    private string $storageFile;
    private int $maxEvents;
    private int $ttlSeconds;

    public function __construct(
        ?string $storageFile = null,
        int $maxEvents = 150,
        int $ttlSeconds = 300
    ) {
        $this->storageFile = $storageFile ?? Path::storage('framework/realtime/events.json');
        $this->maxEvents = max(10, $maxEvents);
        $this->ttlSeconds = max(30, $ttlSeconds);
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function publish(string $topic, array $data): bool
    {
        $trimmedTopic = trim($topic);
        if ($trimmedTopic === '') {
            return false;
        }

        $dir = dirname($this->storageFile);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }

        $handle = @fopen($this->storageFile, 'c+');
        if ($handle === false) {
            return false;
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            return false;
        }

        try {
            $state = $this->readStateFromHandle($handle);
            $now = time();
            $cutoff = $now - $this->ttlSeconds;

            $events = array_values(array_filter(
                $state['events'],
                static fn (array $item): bool => (int)($item['timestamp'] ?? 0) >= $cutoff
            ));

            $nextSeq = ((int)$state['last_seq']) + 1;
            $events[] = [
                'id' => $nextSeq,
                'topic' => $trimmedTopic,
                'data' => $data,
                'timestamp' => $now,
            ];

            if (count($events) > $this->maxEvents) {
                $events = array_slice($events, -$this->maxEvents);
            }

            $payload = json_encode([
                'last_seq' => $nextSeq,
                'events' => $events,
            ], JSON_UNESCAPED_UNICODE);

            if (is_string($payload)) {
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, $payload);
                fflush($handle);
            }

            return true;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    public function pollEvents(array $topics = [], int $sinceId = 0, int $limit = 50): array
    {
        if (!is_file($this->storageFile)) {
            return [];
        }

        $handle = @fopen($this->storageFile, 'rb');
        if ($handle === false) {
            return [];
        }

        if (!flock($handle, LOCK_SH)) {
            fclose($handle);
            return [];
        }

        try {
            $state = $this->readStateFromHandle($handle);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        $cutoff = time() - $this->ttlSeconds;
        $normalizedTopics = array_values(array_filter(array_map('trim', $topics), static fn (string $t): bool => $t !== ''));
        $matched = [];

        foreach ($state['events'] as $event) {
            $id = (int)($event['id'] ?? 0);
            $ts = (int)($event['timestamp'] ?? 0);
            $topic = (string)($event['topic'] ?? '');

            if ($id <= $sinceId || $ts < $cutoff) {
                continue;
            }

            if ($normalizedTopics !== [] && !in_array($topic, $normalizedTopics, true)) {
                continue;
            }

            $matched[] = $event;
        }

        $safeLimit = max(1, min(100, $limit));
        if (count($matched) > $safeLimit) {
            $matched = array_slice($matched, -$safeLimit);
        }

        return $matched;
    }

    public function clear(): void
    {
        if (is_file($this->storageFile)) {
            @unlink($this->storageFile);
        }
    }

    private function readStateFromHandle(mixed $handle): array
    {
        rewind($handle);
        $raw = stream_get_contents($handle);
        if (!is_string($raw) || trim($raw) === '') {
            return ['last_seq' => 0, 'events' => []];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return ['last_seq' => 0, 'events' => []];
        }

        return [
            'last_seq' => (int)($decoded['last_seq'] ?? 0),
            'events' => is_array($decoded['events'] ?? null) ? $decoded['events'] : [],
        ];
    }
}
