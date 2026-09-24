<?php

declare(strict_types=1);

namespace App\Plugins\SceneFinderPlugin\Services;

use App\Application\Contracts\HttpClientInterface;
use App\Plugins\Contracts\SceneSearchProviderInterface;

final class TraceMoeClient implements SceneSearchProviderInterface
{
    private const API_URL = 'https://api.trace.moe/search';

    public function __construct(
        private readonly ?HttpClientInterface $httpClient = null
    ) {
    }

    public function getProviderKey(): string
    {
        return 'trace_moe';
    }

    public function searchByImage(string $imagePathOrUrl, array $options = []): array
    {
        if ($this->httpClient === null || trim($imagePathOrUrl) === '') {
            return [];
        }

        $cutBorders = !empty($options['cutBorders']) ? '&cutBorders=1' : '';
        $anilistFilter = !empty($options['anilistID']) ? '&anilistID=' . (int)$options['anilistID'] : '';
        $url = self::API_URL . '?url=' . urlencode(trim($imagePathOrUrl)) . $cutBorders . $anilistFilter;

        try {
            $response = $this->httpClient->request('GET', $url, [
                'Accept' => 'application/json',
            ], '', 15);

            if (!$response->isSuccessful()) {
                return [];
            }

            $data = json_decode($response->body, true);
            $rawResults = (array)($data['result'] ?? []);
            $normalized = [];

            foreach ($rawResults as $item) {
                $similarity = (float)($item['similarity'] ?? 0.0);
                $fromSeconds = (float)($item['from'] ?? 0.0);
                $toSeconds = (float)($item['to'] ?? 0.0);
                $episode = $item['episode'] ?? null;

                $confidence = $similarity >= 0.88 ? 'high' : ($similarity >= 0.75 ? 'medium' : 'low');

                $normalized[] = [
                    'anilist' => (int)($item['anilist'] ?? 0),
                    'anilist_id' => (int)($item['anilist'] ?? 0),
                    'filename' => (string)($item['filename'] ?? ''),
                    'episode' => $episode !== null ? (float)$episode : null,
                    'from' => $fromSeconds,
                    'to' => $toSeconds,
                    'from_formatted' => sprintf('%02d:%02d', (int)($fromSeconds / 60), (int)fmod($fromSeconds, 60)),
                    'to_formatted' => sprintf('%02d:%02d', (int)($toSeconds / 60), (int)fmod($toSeconds, 60)),
                    'similarity' => round($similarity, 4),
                    'similarity_percent' => round($similarity * 100, 1),
                    'confidence' => $confidence,
                    'video' => (string)($item['video'] ?? ''),
                    'video_url' => (string)($item['video'] ?? ''),
                    'image' => (string)($item['image'] ?? ''),
                    'image_url' => (string)($item['image'] ?? ''),
                ];
            }

            return $normalized;
        } catch (\Throwable) {
            return [];
        }
    }
}
