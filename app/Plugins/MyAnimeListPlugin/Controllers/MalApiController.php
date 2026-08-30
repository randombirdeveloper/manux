<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;

class MalApiController extends ApiController
{
    private MalApiClient $client;

    public function __construct(?MalApiClient $client = null)
    {
        $this->client = $client ?? new MalApiClient();
    }

    public function show(Psr7Request $request, int $userId): Psr7Response
    {
        $profile = $this->client->getProfile($userId);

        if (!$profile instanceof MalProfile) {
            return $this->errorResponse(__('plugins.mal.profile_not_found'), 404);
        }

        return $this->jsonResponse([
            'user_id' => $profile->user_id,
            'mal_username' => $profile->mal_username,
            'anime_count' => $profile->anime_count,
            'manga_count' => $profile->manga_count,
            'mean_score' => $profile->mean_score,
            'days_watched' => $profile->days_watched,
            'stats' => !empty($profile->stats_json) ? json_decode($profile->stats_json, true) : [],
            'last_synced_at' => $profile->last_synced_at,
        ]);
    }

    public function link(Psr7Request $request): Psr7Response
    {
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $username = trim((string)($body['username'] ?? ''));

        if ($username === '') {
            return $this->errorResponse(__('validation.required', ['field' => 'username']), 422);
        }

        $profile = $this->client->linkAccount($currentUserId, $username);

        return $this->jsonResponse([
            'message' => __('plugins.mal.linked_success'),
            'mal_username' => $profile->mal_username,
            'anime_count' => $profile->anime_count,
        ]);
    }

    public function sync(Psr7Request $request): Psr7Response
    {
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $profile = $this->client->syncProfile($currentUserId);

        if (!$profile instanceof MalProfile) {
            return $this->errorResponse(__('plugins.mal.link_required'), 400);
        }

        return $this->jsonResponse([
            'message' => __('plugins.mal.synced_success'),
            'last_synced_at' => $profile->last_synced_at,
        ]);
    }
}
