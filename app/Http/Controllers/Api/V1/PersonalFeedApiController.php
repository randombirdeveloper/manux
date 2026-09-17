<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\UserPreference;
use App\Domain\Repositories\UserPreferenceRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Discovery\Application\Service\PersonalFeedQueryService;

final class PersonalFeedApiController extends ApiController
{
    private PersonalFeedQueryService $feedService;
    private UserPreferenceRepositoryInterface $prefRepo;

    public function __construct(
        ?PersonalFeedQueryService $feedService = null,
        ?UserPreferenceRepositoryInterface $prefRepo = null
    ) {
        $this->feedService = $feedService ?? app(PersonalFeedQueryService::class);
        $this->prefRepo = $prefRepo ?? app(UserPreferenceRepositoryInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $result = $this->feedService->getPersonalFeed($userId, $tenantId);
        if (!$result['feature_enabled']) {
            return $this->jsonResponse([
                'error' => 'feature_disabled',
                'message' => __('feeds.feature_disabled'),
                'items' => [],
            ], 403);
        }

        return $this->jsonResponse([
            'items' => $result['items'],
        ]);
    }

    public function getPreferences(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $pref = $this->prefRepo->findByUser($userId, $tenantId);

        return $this->jsonResponse([
            'default_feed_tab' => $pref->default_feed_tab,
            'search_view_mode' => $pref->search_view_mode,
            'revision' => $pref->revision,
        ]);
    }

    public function updateFeedTabPreference(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $tenantAttr = $request->getAttribute('tenant_id', 'default');
        $tenantId = is_scalar($tenantAttr) ? (string)$tenantAttr : 'default';

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $tab = isset($body['default_feed_tab']) ? trim((string)$body['default_feed_tab']) : '';
        $expectedRev = isset($body['revision']) && is_numeric($body['revision']) ? (int)$body['revision'] : null;

        if (!in_array($tab, ['community', 'personal'], true)) {
            return $this->jsonResponse([
                'error' => 'invalid_tab',
                'message' => __('feeds.invalid_tab'),
            ], 422);
        }

        $pref = $this->prefRepo->findByUser($userId, $tenantId);

        $currentRev = $pref->revision;
        if ($expectedRev !== null && $expectedRev < $currentRev) {
            return $this->jsonResponse([
                'error' => 'revision_conflict',
                'message' => __('feeds.revision_conflict'),
                'current_preferences' => [
                    'default_feed_tab' => $pref->default_feed_tab,
                    'search_view_mode' => $pref->search_view_mode,
                    'revision' => $currentRev,
                ],
            ], 409);
        }

        $pref->default_feed_tab = $tab;
        $pref->revision = $currentRev + 1;
        $this->prefRepo->save($pref);

        return $this->jsonResponse([
            'message' => __('feeds.preference_updated'),
            'preferences' => [
                'default_feed_tab' => $pref->default_feed_tab,
                'search_view_mode' => $pref->search_view_mode,
                'revision' => $pref->revision,
            ],
        ]);
    }
}
